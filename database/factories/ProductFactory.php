<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'slug' => fake()->unique()->slug(),
            'category' => 'Designer Crafts',
            'currency' => 'USD',
            'price' => '12.00',
            'short_description' => fake()->sentence(),
            'stock_quantity' => null,
            'is_published' => true,
            'is_featured' => false,
        ];
    }
}
