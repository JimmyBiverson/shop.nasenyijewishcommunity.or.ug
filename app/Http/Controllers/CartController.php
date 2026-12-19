<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(): View
    {
        $cart = session('cart', []);
        $productIds = array_unique(array_map(
            static fn (string|int $key): int => (int) explode(':', (string) $key, 2)[0],
            array_keys($cart),
        ));
        $products = Product::query()
            ->where('is_published', true)
            ->whereKey($productIds)
            ->get()
            ->keyBy('id');
        $unavailableCount = 0;
        $subtotalCents = 0;
        $currency = null;
        $currencyMismatch = false;
        $items = [];

        foreach ($cart as $cartKey => $quantity) {
            [$productId, $optionIndex] = array_pad(explode(':', (string) $cartKey, 2), 2, null);
            $product = $products->get((int) $productId);

            if ($product === null) {
                $unavailableCount++;

                continue;
            }

            $quantity = (int) $quantity;
            $option = $optionIndex === null ? null : ($product->purchaseOptions()[(int) $optionIndex] ?? null);

            if ($optionIndex !== null && $option === null) {
                $unavailableCount++;

                continue;
            }

            $unitPrice = $option['price'] ?? $product->currentPrice();
            $unitCents = $this->amountToCents($unitPrice);
            $lineCents = $unitCents * $quantity;
            $subtotalCents += $lineCents;
            $currencyMismatch = $currencyMismatch || ($currency !== null && $currency !== $product->currency);
            $currency ??= $product->currency;
            $items[] = [
                'product' => $product,
                'option' => $option,
                'cart_key' => (string) $cartKey,
                'unit_price' => $product->priceLabelFor($unitPrice),
                'quantity' => $quantity,
                'line_total' => $this->formatCents($lineCents, $product->currency),
            ];
        }

        return view('store.cart', [
            'items' => $items,
            'subtotal' => $currencyMismatch ? '—' : $this->formatCents($subtotalCents, $currency ?? 'USD'),
            'unavailableCount' => $unavailableCount,
            'currencyMismatch' => $currencyMismatch,
        ]);
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        $rules = [
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:99'],
            'option' => empty($product->options) ? ['prohibited'] : ['required', 'integer', 'min:0'],
        ];
        $validated = $request->validate($rules);
        $quantity = $validated['quantity'] ?? 1;
        $optionIndex = isset($validated['option']) ? (int) $validated['option'] : null;
        $option = $optionIndex === null ? null : ($product->purchaseOptions()[$optionIndex] ?? null);

        if (! $product->is_published || (! empty($product->options) && $option === null)) {
            return back()->withErrors(['cart' => 'Choose an available product option.']);
        }

        if ($product->stock_quantity !== null && $product->stock_quantity < 1) {
            return back()->withErrors(['cart' => 'This product is currently out of stock.']);
        }

        $cartKey = $this->cartKey($product, $optionIndex);
        $cart = session('cart', []);
        $cartCurrencies = Product::query()
            ->whereKey(array_map(
                static fn (string|int $key): int => (int) explode(':', (string) $key, 2)[0],
                array_keys($cart),
            ))
            ->pluck('currency')
            ->unique()
            ->values();

        if ($cartCurrencies->count() > 1 || ($cartCurrencies->isNotEmpty() && $cartCurrencies->first() !== $product->currency)) {
            return back()->withErrors([
                'cart' => 'Pesapal accepts one currency per payment. Remove the other currency items before adding this product.',
            ]);
        }

        $newQuantity = (int) ($cart[$cartKey] ?? 0) + $quantity;
        $stockQuantity = $option['stock_quantity'] ?? $product->stock_quantity;

        if ($stockQuantity !== null && $newQuantity > $stockQuantity) {
            return back()->withErrors([
                'cart' => 'There are not enough units available for that quantity.',
            ]);
        }

        $cart[$cartKey] = $newQuantity;
        session(['cart' => $cart]);

        return back()->with('success', $product->name.' added to your bag.');
    }

    public function update(Request $request, string $cartKey): RedirectResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        $cart = session('cart', []);
        $parts = explode(':', $cartKey, 2);
        $product = Product::query()->whereKey((int) $parts[0])->firstOrFail();
        $optionIndex = $parts[1] ?? null;
        $option = $optionIndex === null ? null : ($product->purchaseOptions()[(int) $optionIndex] ?? null);

        if (! array_key_exists($cartKey, $cart) || ! $product->is_published || ($optionIndex !== null && $option === null)) {
            return back()->withErrors(['cart' => 'This item is no longer available.']);
        }

        $quantity = $validated['quantity'];
        $stockQuantity = $option['stock_quantity'] ?? $product->stock_quantity;

        if ($stockQuantity !== null && $quantity > $stockQuantity) {
            return back()->withErrors([
                'cart' => 'There are not enough units available for that quantity.',
            ]);
        }

        $cart[$cartKey] = $quantity;
        session(['cart' => $cart]);

        return back()->with('success', 'Bag updated.');
    }

    public function destroy(string $cartKey): RedirectResponse
    {
        $cart = session('cart', []);
        unset($cart[$cartKey]);
        session(['cart' => $cart]);

        return back()->with('success', 'Item removed from your bag.');
    }

    private function amountToCents(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '00');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function cartKey(Product $product, ?int $optionIndex): string
    {
        return $optionIndex === null
            ? (string) $product->id
            : $product->id.':'.$optionIndex;
    }

    private function formatCents(int $amount, string $currency): string
    {
        $formatted = number_format(intdiv($amount, 100), 0, '.', ',').'.'.str_pad(
            (string) ($amount % 100),
            2,
            '0',
            STR_PAD_LEFT,
        );

        return $currency === 'USD' ? '$'.$formatted : $currency.' '.$formatted;
    }
}
