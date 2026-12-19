<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutService
{
    public function __construct(private StoreDeliveryOptions $deliveryOptions) {}

    /**
     * @return array{
     *     items: list<array{product: Product, option_label: string|null, option_index: int|null, quantity: int, unit_price: string, line_total: string, unit_price_amount: string, line_total_amount: string}>,
     *     currency: string|null,
     *     subtotal_cents: int,
     *     subtotal: string,
     *     errors: list<string>
     * }
     */
    public function quote(bool $lockProducts = false): array
    {
        $cart = session('cart', []);
        $errors = [];
        $items = [];
        $subtotalCents = 0;
        $currency = null;

        if (! is_array($cart) || $cart === []) {
            return $this->emptyQuote(['Your bag is empty.']);
        }

        $productIds = [];

        foreach (array_keys($cart) as $cartKey) {
            $productId = explode(':', (string) $cartKey, 2)[0];

            if (! ctype_digit($productId)) {
                $errors[] = 'Your bag contains an invalid item. Remove it and try again.';

                continue;
            }

            $productIds[] = (int) $productId;
        }

        $productQuery = Product::query()
            ->where('is_published', true)
            ->whereKey(array_unique($productIds))
            ->orderBy('id');

        if ($lockProducts) {
            $productQuery->lockForUpdate();
        }

        $products = $productQuery->get()->keyBy('id');

        foreach ($cart as $cartKey => $cartQuantity) {
            [$productId, $optionValue] = array_pad(explode(':', (string) $cartKey, 2), 2, null);
            $product = ctype_digit($productId) ? $products->get((int) $productId) : null;

            if ($product === null) {
                $errors[] = 'A product in your bag is no longer available.';

                continue;
            }

            $quantity = filter_var($cartQuantity, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1, 'max_range' => 99],
            ]);

            if ($quantity === false) {
                $errors[] = 'A product quantity in your bag is invalid.';

                continue;
            }

            $optionIndex = null;
            $option = null;

            if ($optionValue !== null) {
                if (! ctype_digit($optionValue)) {
                    $errors[] = 'A product option in your bag is invalid.';

                    continue;
                }

                $optionIndex = (int) $optionValue;
                $option = $product->purchaseOptions()[$optionIndex] ?? null;

                if ($option === null) {
                    $errors[] = 'A product option in your bag is no longer available.';

                    continue;
                }
            } elseif (! empty($product->options)) {
                $errors[] = 'Choose an option for '.$product->name.' before checkout.';

                continue;
            }

            $stockQuantity = $option['stock_quantity'] ?? $product->stock_quantity;

            if ($stockQuantity !== null && ($stockQuantity < 1 || $quantity > $stockQuantity)) {
                $errors[] = 'There is not enough stock for '.$product->name.'.';

                continue;
            }

            $itemCurrency = strtoupper($product->currency);

            if (preg_match('/\A[A-Z]{3}\z/', $itemCurrency) !== 1) {
                $errors[] = 'A product has an invalid currency code.';

                continue;
            }

            if ($currency !== null && $currency !== $itemCurrency) {
                $errors[] = 'Your bag must use one currency per Pesapal payment. Remove items in a different currency.';

                continue;
            }

            $currency = $itemCurrency;
            $unitPrice = $option['price'] ?? $product->currentPrice();
            $unitCents = $this->amountToCents($unitPrice);
            $lineCents = $unitCents * $quantity;
            $subtotalCents += $lineCents;
            $items[] = [
                'product' => $product,
                'option_label' => $option['label'] ?? null,
                'option_index' => $optionIndex,
                'quantity' => $quantity,
                'unit_price' => $this->formatMoney($unitCents, $itemCurrency),
                'line_total' => $this->formatMoney($lineCents, $itemCurrency),
                'unit_price_amount' => $this->fromCents($unitCents),
                'line_total_amount' => $this->fromCents($lineCents),
            ];
        }

        return [
            'items' => $items,
            'currency' => $currency,
            'subtotal_cents' => $subtotalCents,
            'subtotal' => $this->formatMoney($subtotalCents, $currency ?? 'USD'),
            'errors' => array_values(array_unique($errors)),
        ];
    }

    /**
     * @param  array{recipient_name: string, phone_number: string, address_line_1: string, address_line_2?: string|null, city: string, delivery_note?: string|null, delivery_zone: string}  $details
     */
    public function createOrder(User $customer, array $details): Order
    {
        return DB::transaction(function () use ($customer, $details): Order {
            $quote = $this->quote(lockProducts: true);

            if ($quote['errors'] !== [] || $quote['items'] === [] || $quote['currency'] === null) {
                throw ValidationException::withMessages([
                    'checkout' => $quote['errors'][0] ?? 'Your bag is empty.',
                ]);
            }

            $zone = $this->deliveryOptions->findZone($details['delivery_zone'], $quote['currency']);

            if ($zone === null || ! $this->deliveryOptions->isConfigured()) {
                throw ValidationException::withMessages([
                    'delivery_zone' => 'The selected delivery option is unavailable. Check the shop delivery settings.',
                ]);
            }

            $deliveryFeeCents = $this->amountToCents($zone['fee']);
            $totalCents = $quote['subtotal_cents'] + $deliveryFeeCents;
            $order = Order::query()->create([
                'user_id' => $customer->id,
                'reference' => (string) Str::uuid(),
                'currency' => $quote['currency'],
                'subtotal' => $this->fromCents($quote['subtotal_cents']),
                'delivery_fee' => $this->fromCents($deliveryFeeCents),
                'total' => $this->fromCents($totalCents),
                'payment_status' => 'initiating',
                'fulfillment_status' => 'awaiting_payment',
                'delivery_zone' => $zone['area'],
                'fulfillment_terms' => $this->deliveryOptions->fulfillmentTerms(),
                'recipient_name' => $details['recipient_name'],
                'phone_number' => $details['phone_number'],
                'country_code' => $zone['country_code'],
                'address_line_1' => $details['address_line_1'],
                'address_line_2' => $details['address_line_2'] ?? null,
                'city' => $details['city'],
                'delivery_note' => $details['delivery_note'] ?? null,
            ]);

            foreach ($quote['items'] as $item) {
                $order->items()->create([
                    'product_id' => $item['product']->id,
                    'product_name' => $item['product']->name,
                    'product_sku' => $item['product']->sku,
                    'option_label' => $item['option_label'],
                    'option_index' => $item['option_index'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price_amount'],
                    'line_total' => $item['line_total_amount'],
                ]);
            }

            return $order;
        });
    }

    private function emptyQuote(array $errors): array
    {
        return [
            'items' => [],
            'currency' => null,
            'subtotal_cents' => 0,
            'subtotal' => '$0.00',
            'errors' => $errors,
        ];
    }

    private function amountToCents(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '00');

        return ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }

    private function fromCents(int $amount): string
    {
        return intdiv($amount, 100).'.'.str_pad((string) ($amount % 100), 2, '0', STR_PAD_LEFT);
    }

    private function formatMoney(int $amount, string $currency): string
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
