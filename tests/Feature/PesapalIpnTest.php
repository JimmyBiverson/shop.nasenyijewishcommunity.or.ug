<?php

namespace Tests\Feature;

use App\Mail\OrderPaid;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\StoreSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PesapalIpnTest extends TestCase
{
    use RefreshDatabase;

    public function test_ipn_verifies_a_completed_payment_and_is_idempotent(): void
    {
        $product = Product::factory()->create(['stock_quantity' => 3]);
        $order = Order::factory()->create([
            'currency' => 'USD',
            'total' => '17.00',
            'pesapal_tracking_id' => '8f69231f-e317-46b8-b16c-f9ac50cecc6b',
        ]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'option_index' => null,
            'quantity' => 1,
            'unit_price' => '12.00',
            'line_total' => '12.00',
        ]);
        app(StoreSettings::class)->putMany([
            'email.admin_address' => 'store@example.com',
            'email.from_address' => 'hello@example.com',
            'email.from_name' => 'Nasenyi Store',
            'email.smtp_host' => 'smtp.example.com',
            'email.smtp_port' => '587',
            'email.smtp_username' => 'hello@example.com',
            'email.smtp_password' => 'stored-app-password',
            'email.smtp_encryption' => 'starttls',
        ]);
        Mail::fake();
        $this->configurePesapal($order, [
            'status_code' => 1,
            'payment_status_description' => 'Completed',
        ]);

        $payload = [
            'OrderNotificationType' => 'IPNCHANGE',
            'OrderTrackingId' => $order->pesapal_tracking_id,
            'OrderMerchantReference' => $order->reference,
        ];

        $this->get(route('pesapal.ipn', $payload))
            ->assertOk()
            ->assertJson([
                'orderNotificationType' => 'IPNCHANGE',
                'orderTrackingId' => $order->pesapal_tracking_id,
                'orderMerchantReference' => $order->reference,
                'status' => 200,
            ]);

        $this->get(route('pesapal.ipn', $payload))->assertOk();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'completed',
            'fulfillment_status' => 'processing',
            'confirmation_code' => 'pesapal-confirmation',
        ]);
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'stock_quantity' => 2,
        ]);
        Http::assertSentCount(4);
        Mail::assertSentCount(2);
        Mail::assertSent(OrderPaid::class, fn (OrderPaid $mail): bool => $mail->hasTo('store@example.com'));
        Mail::assertSent(OrderPaid::class, fn (OrderPaid $mail): bool => $mail->hasTo($order->user->email));
    }

    public function test_paid_order_needs_inventory_attention_if_its_option_was_removed(): void
    {
        $product = Product::factory()->create([
            'options' => [
                ['label' => 'Original option', 'price' => '17.00', 'stock_quantity' => 3],
            ],
        ]);
        $order = Order::factory()->create([
            'currency' => 'USD',
            'total' => '17.00',
            'pesapal_tracking_id' => '8f69231f-e317-46b8-b16c-f9ac50cecc6b',
        ]);
        OrderItem::factory()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'option_label' => 'Original option',
            'option_index' => 0,
            'quantity' => 1,
            'unit_price' => '17.00',
            'line_total' => '17.00',
        ]);
        $product->update([
            'options' => [
                ['label' => 'Replacement option', 'price' => '17.00', 'stock_quantity' => 3],
            ],
        ]);
        $this->configurePesapal($order, [
            'status_code' => 1,
            'payment_status_description' => 'Completed',
        ]);

        $this->get(route('pesapal.ipn', [
            'OrderNotificationType' => 'IPNCHANGE',
            'OrderTrackingId' => $order->pesapal_tracking_id,
            'OrderMerchantReference' => $order->reference,
        ]))->assertOk();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'completed',
            'fulfillment_status' => 'inventory_attention',
        ]);
        $this->assertSame(3, $product->fresh()->purchaseOptions()[0]['stock_quantity']);
    }

    public function test_ipn_does_not_mark_an_order_paid_when_amount_does_not_match(): void
    {
        $order = Order::factory()->create([
            'currency' => 'USD',
            'total' => '17.00',
            'pesapal_tracking_id' => '8f69231f-e317-46b8-b16c-f9ac50cecc6b',
        ]);
        $this->configurePesapal($order, [
            'amount' => 1.00,
            'status_code' => 1,
        ]);

        $this->get(route('pesapal.ipn', [
            'OrderNotificationType' => 'IPNCHANGE',
            'OrderTrackingId' => $order->pesapal_tracking_id,
            'OrderMerchantReference' => $order->reference,
        ]))
            ->assertStatus(503)
            ->assertJson(['status' => 500]);

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'pending',
        ]);
    }

    /**
     * @param  array<string, int|string|float>  $overrides
     */
    private function configurePesapal(Order $order, array $overrides = []): void
    {
        app(StoreSettings::class)->putMany([
            'payments.pesapal.environment' => 'sandbox',
            'payments.pesapal.consumer_key' => 'sandbox-merchant-key',
            'payments.pesapal.consumer_secret' => 'sandbox-merchant-secret',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://cybqa.pesapal.com/pesapalv3/api/Auth/RequestToken' => Http::response([
                'token' => 'sandbox-access-token',
                'status' => '200',
            ]),
            'https://cybqa.pesapal.com/pesapalv3/api/Transactions/GetTransactionStatus*' => Http::response(array_merge([
                'status' => '200',
                'merchant_reference' => $order->reference,
                'currency' => $order->currency,
                'amount' => (float) $order->total,
                'status_code' => 2,
                'payment_method' => 'Visa',
                'confirmation_code' => 'pesapal-confirmation',
            ], $overrides)),
        ]);
    }
}
