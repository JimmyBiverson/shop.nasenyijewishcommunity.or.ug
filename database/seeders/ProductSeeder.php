<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $products = [
            [
                'name' => 'Base craft',
                'slug' => 'base-craft',
                'category' => 'Designer Crafts',
                'price' => '6.00',
                'short_description' => 'Base Craft is a handcrafted crochet kippah collection combining traditional craftsmanship, distinctive patterns, and modern style for everyday wear and special occasions.',
                'image_path' => 'products/6.jpeg',
                'image_alt' => 'Hand-crocheted kippah in black, green, and blue yarn on a wooden display.',
                'stock_quantity' => 6,
                'is_featured' => true,
            ],
            [
                'name' => 'Designer Craft',
                'slug' => 'designer-craft',
                'category' => 'Ground Crafts',
                'price' => '6.00',
                'price_max' => '9.00',
                'short_description' => 'A premium collection of handcrafted crochet kippahs featuring elegant patterns, refined detailing, and distinctive designs.',
                'options' => [
                    ['label' => 'Small / Black', 'price' => '6.00', 'stock_quantity' => null],
                    ['label' => 'Small / Blue', 'price' => '6.00', 'stock_quantity' => null],
                    ['label' => 'Medium / Black', 'price' => '9.00', 'stock_quantity' => null],
                    ['label' => 'Medium / Blue', 'price' => '9.00', 'stock_quantity' => null],
                ],
                'image_path' => 'products/12.jpeg',
                'image_alt' => 'Blue hand-crocheted kippah with a white menorah motif.',
                'is_featured' => true,
            ],
            [
                'name' => 'Eden Kippah',
                'slug' => 'eden-kippah',
                'category' => 'Designer Crafts',
                'price' => '15.00',
                'sale_price' => '12.00',
                'short_description' => 'A beautifully crafted kippah combining elegant design, comfort, and timeless character for everyday wear, prayer, celebrations, and special occasions.',
                'image_path' => 'products/4.jpeg',
                'image_alt' => 'Blue and green hand-crocheted kippah with a gold and light-blue pattern.',
                'is_featured' => true,
            ],
            [
                'name' => 'Galil Kippah',
                'slug' => 'galil-kippah',
                'category' => 'Designer Crafts',
                'price' => '17.00',
                'sale_price' => '12.00',
                'short_description' => 'A stylish and comfortable Galil Kippah, thoughtfully crafted for everyday wear, prayer, Shabbat, and special Jewish occasions.',
                'image_path' => 'products/2.jpeg',
                'image_alt' => 'Black hand-crocheted kippah with blue, green, and white stitching.',
            ],
            [
                'name' => 'Kabbalah Kippah',
                'slug' => 'kabbalah-kippah',
                'category' => 'Designer Crafts',
                'price' => '14.00',
                'sale_price' => '13.00',
                'short_description' => 'A distinctive Kabbalah Kippah that brings together elegant craftsmanship, spiritual character, and timeless Jewish tradition.',
                'image_path' => 'products/5.jpeg',
                'image_alt' => 'Black hand-crocheted kippah with a tan geometric pattern.',
            ],
            [
                'name' => 'Keshet Kippah',
                'slug' => 'keshet-kippah',
                'category' => 'Designer Crafts',
                'price' => '14.00',
                'sale_price' => '13.00',
                'short_description' => 'A beautifully crafted Keshet Kippah featuring a timeless design that combines comfort, elegance, and Jewish tradition.',
                'image_path' => 'products/1.jpeg',
                'image_alt' => 'Green, gold, black, and white hand-crocheted kippah.',
            ],
            [
                'name' => 'Mordecai Kippah',
                'slug' => 'mordecai-kippah',
                'category' => 'Designer Crafts',
                'price' => '15.00',
                'sale_price' => '11.00',
                'short_description' => 'A classic and elegantly crafted Mordecai Kippah designed for comfortable everyday wear, prayer, Shabbat, and special occasions.',
                'image_path' => 'products/10.jpeg',
                'image_alt' => 'Blue hand-crocheted kippah with a white menorah motif.',
            ],
            [
                'name' => 'Shalem Kippah',
                'slug' => 'shalem-kippah',
                'category' => 'Designer Crafts',
                'price' => '13.00',
                'sale_price' => '12.00',
                'short_description' => 'A beautifully crafted Shalem Kippah designed to combine comfort, elegance, and timeless Jewish tradition for everyday wear and special occasions.',
                'image_path' => 'products/9.jpeg',
                'image_alt' => 'Royal-blue hand-crocheted kippah with white stitching.',
            ],
            [
                'name' => 'Sinai Kippah',
                'slug' => 'sinai-kippah',
                'category' => 'Designer Crafts',
                'price' => '14.00',
                'sale_price' => '13.00',
                'short_description' => 'A beautifully crafted Sinai Kippah that combines timeless Jewish tradition, elegant style, and comfortable everyday wear.',
                'image_path' => 'products/7.jpeg',
                'image_alt' => 'Black and pale-blue hand-crocheted kippah with a geometric pattern.',
            ],
            [
                'name' => 'Sipi Kippah',
                'slug' => 'sipi-kippah',
                'category' => 'Designer Crafts',
                'price' => '13.00',
                'sale_price' => '11.00',
                'short_description' => 'A stylish and comfortable Sipi Kippah, thoughtfully crafted to bring together traditional character, elegant design, and everyday comfort.',
                'image_path' => 'products/6.jpeg',
                'image_alt' => 'Hand-crocheted kippah in black, green, and blue yarn on a wooden display.',
            ],
        ];

        foreach ($products as $product) {
            Product::query()->firstOrCreate(
                ['slug' => $product['slug']],
                [
                    ...$product,
                    'currency' => 'USD',
                    'is_published' => true,
                    'is_featured' => $product['is_featured'] ?? false,
                ],
            );
        }
    }
}
