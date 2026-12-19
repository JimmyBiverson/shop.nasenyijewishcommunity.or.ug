<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveProductRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $variants = $this->input('variants');
        $options = [];

        if (is_string($variants) && trim($variants) !== '') {
            foreach (preg_split('/\R/', trim($variants)) ?: [] as $line) {
                $parts = array_map('trim', explode('|', $line));

                $options[] = [
                    'label' => $parts[0] ?? '',
                    'price' => count($parts) >= 2 && count($parts) <= 3 ? ($parts[1] ?? '') : '',
                    'stock_quantity' => isset($parts[2]) && $parts[2] !== '' ? $parts[2] : null,
                ];
            }
        }

        $this->merge(['options' => $options]);
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $product = $this->route('product');
        $ignoreId = $product instanceof Product ? $product->id : null;

        return [
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['required', 'string', 'alpha_dash', 'max:180', Rule::unique('products', 'slug')->ignore($ignoreId)],
            'sku' => ['nullable', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($ignoreId)],
            'category' => ['required', 'string', 'max:120'],
            'currency' => ['required', 'string', 'regex:/\A[A-Z]{3}\z/'],
            'price' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'sale_price' => ['nullable', 'numeric', 'gt:0', 'lt:price'],
            'price_max' => ['nullable', 'numeric', 'gte:price', 'max:99999999.99'],
            'short_description' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string', 'max:10000'],
            'stock_quantity' => ['nullable', 'integer', 'min:0'],
            'variants' => ['nullable', 'string', 'max:3000'],
            'options' => ['nullable', 'array', 'max:30'],
            'options.*.label' => ['required', 'string', 'max:100'],
            'options.*.price' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'options.*.stock_quantity' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072', 'dimensions:min_width=300,min_height=300,max_width=6000,max_height=6000'],
            'image_alt' => ['nullable', 'string', 'max:200'],
            'is_published' => ['sometimes', 'boolean'],
            'is_featured' => ['sometimes', 'boolean'],
        ];
    }
}
