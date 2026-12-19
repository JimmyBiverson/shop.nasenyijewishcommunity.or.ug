<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use UnexpectedValueException;

class OrderPaymentService
{
    public function __construct(
        private PesapalClient $pesapal,
        private StoreMailSettings $mailSettings,
    ) {}

    public function verify(Order $order, string $trackingId): Order
    {
        if (
            $order->pesapal_tracking_id === null
            || ! hash_equals(strtolower($order->pesapal_tracking_id), strtolower($trackingId))
        ) {
            throw new InvalidArgumentException('This Pesapal tracking ID does not match the order.');
        }

        $payment = $this->pesapal->transactionStatus($trackingId);

        if (
            ($payment['merchant_reference'] ?? null) !== $order->reference
            || strtoupper((string) ($payment['currency'] ?? '')) !== $order->currency
            || $this->amountToCents($payment['amount'] ?? null) !== $this->amountToCents($order->total)
        ) {
            throw new UnexpectedValueException('Pesapal transaction details do not match this order.');
        }

        $statusCode = filter_var($payment['status_code'] ?? null, FILTER_VALIDATE_INT);

        if (! in_array($statusCode, [0, 1, 2, 3], true)) {
            throw new UnexpectedValueException('Pesapal returned an unknown transaction status.');
        }

        $shouldSendPaidEmail = DB::transaction(function () use ($order, $payment, $statusCode): bool {
            $lockedOrder = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($statusCode === 1 && ! in_array($lockedOrder->payment_status, ['completed', 'reversed'], true)) {
                $hasInventory = $this->deductInventory($lockedOrder);
                $lockedOrder->update([
                    'payment_status' => 'completed',
                    'fulfillment_status' => $hasInventory ? 'processing' : 'inventory_attention',
                    'payment_method' => $this->nullableString($payment['payment_method'] ?? null),
                    'confirmation_code' => $this->nullableString($payment['confirmation_code'] ?? null),
                    'paid_at' => now(),
                ]);

                return true;
            }

            if ($statusCode === 3 && $lockedOrder->payment_status !== 'reversed') {
                if ($lockedOrder->payment_status === 'completed' && $lockedOrder->fulfillment_status === 'processing') {
                    $this->restoreInventory($lockedOrder);
                }

                $lockedOrder->update([
                    'payment_status' => 'reversed',
                    'fulfillment_status' => 'payment_reversed',
                ]);
            } elseif (
                in_array($statusCode, [0, 2], true)
                && ! in_array($lockedOrder->payment_status, ['completed', 'reversed'], true)
            ) {
                $lockedOrder->update([
                    'payment_status' => 'failed',
                    'fulfillment_status' => 'payment_failed',
                ]);
            }

            return false;
        });

        $order->refresh();

        if ($shouldSendPaidEmail) {
            $this->mailSettings->sendOrderPaid($order->load(['user', 'items']));
        }

        return $order;
    }

    private function deductInventory(Order $order): bool
    {
        $items = $order->items()->get();
        $products = Product::withTrashed()
            ->whereKey($items->pluck('product_id')->filter()->unique()->all())
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
        $requirements = $this->inventoryRequirements($items, $products);

        foreach ($requirements as $productId => $requirement) {
            $product = $products->get($productId);

            if ($product === null || $requirement['invalid_option']) {
                return false;
            }

            if (
                $requirement['product'] > 0
                && $product->stock_quantity !== null
                && $product->stock_quantity < $requirement['product']
            ) {
                return false;
            }

            $options = $product->purchaseOptions();

            foreach ($requirement['options'] as $optionIndex => $quantity) {
                if (
                    ! isset($options[$optionIndex])
                    || ($options[$optionIndex]['stock_quantity'] ?? null) === null
                    || $options[$optionIndex]['stock_quantity'] < $quantity
                ) {
                    return false;
                }
            }
        }

        foreach ($requirements as $productId => $requirement) {
            $product = $products->get($productId);

            if ($requirement['invalid_option']) {
                continue;
            }

            $options = $product->purchaseOptions();

            if ($requirement['product'] > 0 && $product->stock_quantity !== null) {
                $product->stock_quantity -= $requirement['product'];
            }

            foreach ($requirement['options'] as $optionIndex => $quantity) {
                $options[$optionIndex]['stock_quantity'] -= $quantity;
            }

            if ($options !== $product->purchaseOptions()) {
                $product->options = $options;
            }

            if ($requirement['product'] > 0 || $requirement['options'] !== []) {
                $product->save();
            }
        }

        return true;
    }

    private function restoreInventory(Order $order): void
    {
        $items = $order->items()->get();
        $products = Product::withTrashed()
            ->whereKey($items->pluck('product_id')->filter()->unique()->all())
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');
        $requirements = $this->inventoryRequirements($items, $products);

        foreach ($requirements as $productId => $requirement) {
            $product = $products->get($productId);

            if ($product === null) {
                continue;
            }

            $options = $product->purchaseOptions();

            if ($requirement['product'] > 0 && $product->stock_quantity !== null) {
                $product->stock_quantity += $requirement['product'];
            }

            foreach ($requirement['options'] as $optionIndex => $quantity) {
                if (isset($options[$optionIndex]) && ($options[$optionIndex]['stock_quantity'] ?? null) !== null) {
                    $options[$optionIndex]['stock_quantity'] += $quantity;
                }
            }

            if ($options !== $product->purchaseOptions()) {
                $product->options = $options;
            }

            $product->save();
        }
    }

    /**
     * @param  EloquentCollection<int, OrderItem>  $items
     * @param  EloquentCollection<int, Product>  $products
     * @return array<int, array{product: int, options: array<int, int>, invalid_option: bool}>
     */
    private function inventoryRequirements(EloquentCollection $items, EloquentCollection $products): array
    {
        $requirements = [];

        foreach ($items as $item) {
            if ($item->product_id === null) {
                continue;
            }

            $requirements[$item->product_id] ??= ['product' => 0, 'options' => [], 'invalid_option' => false];
            $product = $products->get($item->product_id);
            $options = $product?->purchaseOptions() ?? [];
            $option = null;

            if ($item->option_index !== null) {
                $option = $options[$item->option_index] ?? null;

                if ($option === null || ($option['label'] ?? null) !== $item->option_label) {
                    $requirements[$item->product_id]['invalid_option'] = true;

                    continue;
                }
            }

            if ($option !== null && ($option['stock_quantity'] ?? null) !== null) {
                $requirements[$item->product_id]['options'][$item->option_index] =
                    ($requirements[$item->product_id]['options'][$item->option_index] ?? 0) + $item->quantity;
            } else {
                $requirements[$item->product_id]['product'] += $item->quantity;
            }
        }

        return $requirements;
    }

    private function amountToCents(mixed $amount): ?int
    {
        if (! is_string($amount) && ! is_int($amount) && ! is_float($amount)) {
            return null;
        }

        $amount = (string) $amount;

        if (preg_match('/\A\d+(?:\.\d{1,2})?\z/', $amount) !== 1) {
            return null;
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '00');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function nullableString(mixed $value): ?string
    {
        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }
}
