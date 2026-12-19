<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\StoreDeliveryOptions;
use App\Services\StoreSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_checkout(): void
    {
        $this->get(route('checkout.show'))
            ->assertRedirect(route('login'));
    }

    public function test_checkout_waits_for_delivery_terms_and_matching_rates(): void
    {
        $customer = User::factory()->create();
        $product = Product::factory()->create(['currency' => 'USD']);
        $this->configurePesapal();

        $this->actingAs($customer)
            ->post(route('cart.store', ['product' => $product->id]), ['quantity' => 1])
            ->assertRedirect();

        $this->get(route('checkout.show'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHasErrors('checkout');
    }

    public function test_customer_checkout_creates_a_pending_order_and_redirects_to_pesapal(): void
    {
        $customer = User::factory()->create();
        $product = Product::factory()->create([
            'currency' => 'USD',
            'price' => '12.00',
            'stock_quantity' => 4,
        ]);
        config(['app.url' => 'https://shop.example']);
        $this->configurePesapal();
        app(StoreDeliveryOptions::class)->save(
            'Kampala | UG | USD | 5.00',
            'Delivery within the configured area. Contact the store for fulfilment updates.',
        );
        Http::preventStrayRequests();
        Http::fake([
            'https://cybqa.pesapal.com/pesapalv3/api/Auth/RequestToken' => Http::response([
                'token' => 'sandbox-access-token',
                'status' => '200',
            ]),
            'https://cybqa.pesapal.com/pesapalv3/api/Transactions/SubmitOrderRequest' => function (ClientRequest $request) {
                return Http::response([
                    'status' => '200',
                    'merchant_reference' => $request['id'],
                    'order_tracking_id' => '8f69231f-e317-46b8-b16c-f9ac50cecc6b',
                    'redirect_url' => 'https://cybqa.pesapal.com/PesapalIframe3/Index?OrderTrackingId=8f69231f-e317-46b8-b16c-f9ac50cecc6b',
                ]);
            },
        ]);

        $this->actingAs($customer)
            ->post(route('cart.store', ['product' => $product->id]), ['quantity' => 1])
            ->assertRedirect();

        $this->get(route('checkout.show'))
            ->assertOk()
            ->assertSee('Delivery within the configured area')
            ->assertSee('USD 5.00 delivery')
            ->assertSee('USD 17.00');

        $this->post(route('checkout.store'), [
            'delivery_zone' => 'kampala-ug-usd',
            'recipient_name' => 'Nasenyi Customer',
            'phone_number' => '+256700000000',
            'address_line_1' => '12 Main Street',
            'city' => 'Kampala',
            'terms_accepted' => '1',
            'delivery_fee' => '0.01',
        ])->assertRedirect('https://cybqa.pesapal.com/PesapalIframe3/Index?OrderTrackingId=8f69231f-e317-46b8-b16c-f9ac50cecc6b');

        $order = Order::query()->with('items')->firstOrFail();
        $this->assertSame('pending', $order->payment_status);
        $this->assertSame('USD', $order->currency);
        $this->assertSame('12.00', $order->subtotal);
        $this->assertSame('5.00', $order->delivery_fee);
        $this->assertSame('17.00', $order->total);
        $this->assertSame('Kampala', $order->delivery_zone);
        $this->assertSame('Delivery within the configured area. Contact the store for fulfilment updates.', $order->fulfillment_terms);
        $this->assertCount(1, $order->items);
        $this->assertSame('12.00', $order->items[0]->unit_price);
        $this->assertSame([], session('cart', []));
        Http::assertSentCount(2);
        Http::assertSent(fn (ClientRequest $request): bool => str_ends_with($request->url(), '/Transactions/SubmitOrderRequest')
            && $request->hasHeader('Authorization', 'Bearer sandbox-access-token')
            && $request['currency'] === 'USD'
            && $request['amount'] === 17.0
            && $request['notification_id'] === '3b4cb675-6f43-49b0-aef9-d54665cfb0e8'
            && $request['billing_address']['email_address'] === $customer->email
            && str_contains($request['callback_url'], '/payments/pesapal/callback'));
    }

    public function test_customer_cannot_checkout_a_bag_with_multiple_currencies(): void
    {
        $customer = User::factory()->create();
        $usdProduct = Product::factory()->create(['currency' => 'USD']);
        $ugxProduct = Product::factory()->create(['currency' => 'UGX']);

        $this->actingAs($customer)
            ->withSession(['cart' => [
                (string) $usdProduct->id => 1,
                (string) $ugxProduct->id => 1,
            ]])
            ->get(route('checkout.show'))
            ->assertRedirect(route('cart.index'))
            ->assertSessionHasErrors('checkout');
    }

    public function test_customer_cannot_add_a_different_currency_to_an_existing_bag(): void
    {
        $customer = User::factory()->create();
        $usdProduct = Product::factory()->create(['currency' => 'USD']);
        $ugxProduct = Product::factory()->create(['currency' => 'UGX']);

        $this->actingAs($customer)
            ->post(route('cart.store', ['product' => $usdProduct->id]), ['quantity' => 1])
            ->assertRedirect();

        $this->post(route('cart.store', ['product' => $ugxProduct->id]), ['quantity' => 1])
            ->assertRedirect()
            ->assertSessionHasErrors('cart');

        $this->assertSame([(string) $usdProduct->id => 1], session('cart'));
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $order = Order::factory()->create();
        $otherCustomer = User::factory()->create();

        $this->actingAs($otherCustomer)
            ->get(route('account.orders.show', ['order' => $order->reference]))
            ->assertNotFound();
    }

    private function configurePesapal(): void
    {
        app(StoreSettings::class)->putMany([
            'payments.pesapal.environment' => 'sandbox',
            'payments.pesapal.consumer_key' => 'sandbox-merchant-key',
            'payments.pesapal.consumer_secret' => 'sandbox-merchant-secret',
            'payments.pesapal.notification_id' => '3b4cb675-6f43-49b0-aef9-d54665cfb0e8',
        ]);
    }
}
