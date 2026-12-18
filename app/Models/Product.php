<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'name',
    'slug',
    'sku',
    'category',
    'currency',
    'price',
    'sale_price',
    'price_max',
    'short_description',
    'description',
    'options',
    'image_path',
    'image_alt',
    'stock_quantity',
    'is_published',
    'is_featured',
])]

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'options' => 'array',
            'price' => 'decimal:2',
            'sale_price' => 'decimal:2',
            'price_max' => 'decimal:2',
            'stock_quantity' => 'integer',
            'is_published' => 'boolean',
            'is_featured' => 'boolean',
        ];
    }

    public function getImageUrlAttribute(): ?string
    {
        if ($this->image_path === null) {
            return null;
        }

        return is_dir(public_path('storage'))
            ? Storage::disk('public')->url($this->image_path)
            : route('store-media.show', ['path' => $this->image_path]);
    }

    public function currentPrice(): string
    {
        return $this->sale_price ?? $this->price;
    }

    public function priceLabel(): string
    {
        if ($this->price_max !== null) {
            return $this->formatPrice($this->price).' - '.$this->formatPrice($this->price_max);
        }

        return $this->formatPrice($this->currentPrice());
    }

    public function regularPriceLabel(): string
    {
        return $this->formatPrice($this->price);
    }

    public function priceLabelFor(string $amount): string
    {
        return $this->formatPrice($amount);
    }

    public function isOnSale(): bool
    {
        return $this->sale_price !== null && $this->sale_price < $this->price;
    }

    public function canBePurchasedWithoutOptions(): bool
    {
        return $this->is_published
            && empty($this->options)
            && ($this->stock_quantity === null || $this->stock_quantity > 0);
    }

    /**
     * @return array<int, array{label: string, price: string, stock_quantity: int|null}>
     */
    public function purchaseOptions(): array
    {
        return $this->options ?? [];
    }

    private function formatPrice(string $amount): string
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '00');
        $formatted = number_format((int) $whole, 0, '.', ',');
        $fraction = rtrim(str_pad($fraction, 2, '0'), '0');
        $formatted .= $fraction === '' ? '' : '.'.$fraction;

        return match ($this->currency) {
            'USD' => '$'.$formatted,
            default => $this->currency.' '.$formatted,
        };
    }
}
