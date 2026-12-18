<?php

namespace Tests\Feature;

use App\Mail\CustomerRegistered;
use App\Models\User;
use Tests\TestCase;

class CustomerRegisteredTest extends TestCase
{
    public function test_registration_notice_escapes_customer_supplied_name(): void
    {
        $customer = User::factory()->make([
            'name' => '<script>alert(1)</script>',
            'email' => 'customer@example.com',
        ]);
        $html = (new CustomerRegistered($customer))->render();

        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringNotContainsString('<script>alert(1)</script>', $html);
    }
}
