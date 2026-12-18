<?php

namespace Tests\Feature;

use Tests\TestCase;

class PesapalIpnTest extends TestCase
{
    public function test_shop_ipn_does_not_acknowledge_unprocessed_payments(): void
    {
        $this->get(route('pesapal.ipn', [
            'OrderNotificationType' => 'IPNCHANGE',
            'OrderTrackingId' => '8f69231f-e317-46b8-b16c-f9ac50cecc6b',
            'OrderMerchantReference' => 'shop-order-123',
        ]))
            ->assertStatus(503)
            ->assertJson([
                'status' => 503,
                'message' => 'Store order payment processing is not enabled.',
            ]);
    }
}
