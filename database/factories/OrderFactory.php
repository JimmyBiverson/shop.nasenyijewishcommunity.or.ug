<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'reference' => (string) Str::uuid(),
            'currency' => 'USD',
            'subtotal' => '12.00',
            'delivery_fee' => '0.00',
            'total' => '12.00',
            'payment_status' => 'pending',
            'fulfillment_status' => 'awaiting_payment',
            'delivery_zone' => 'Kampala',
            'fulfillment_terms' => 'Factory fulfilment terms.',
            'recipient_name' => fake()->name(),
            'phone_number' => '+256700000000',
            'country_code' => 'UG',
            'address_line_1' => fake()->streetAddress(),
            'city' => 'Kampala',
        ];
    }
}
