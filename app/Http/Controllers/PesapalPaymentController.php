<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\User;
use App\Services\OrderPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PesapalPaymentController extends Controller
{
    public function callback(Request $request, OrderPaymentService $payments): RedirectResponse
    {
        $reference = $request->query('OrderMerchantReference');
        $trackingId = $request->query('OrderTrackingId');
        $customer = $request->user();

        if (
            ! $customer instanceof User
            || ! is_string($reference)
            || ! Str::isUuid($reference)
            || ! is_string($trackingId)
            || ! Str::isUuid($trackingId)
        ) {
            return redirect()->route('account')->withErrors([
                'payment' => 'Pesapal returned an invalid payment reference. Your payment status will update when the shop receives its IPN.',
            ]);
        }

        $order = Order::query()
            ->whereBelongsTo($customer)
            ->where('reference', strtolower($reference))
            ->firstOrFail();

        try {
            $order = $payments->verify($order, $trackingId);
        } catch (\InvalidArgumentException|\RuntimeException|\UnexpectedValueException $exception) {
            return redirect()
                ->route('account.orders.show', ['order' => $order->reference])
                ->withErrors(['payment' => $exception->getMessage()]);
        }

        return redirect()->route('account.orders.show', ['order' => $order->reference]);
    }

    public function cancel(Request $request, string $order): RedirectResponse
    {
        $customer = $request->user();

        if (! $customer instanceof User) {
            return redirect()->route('login');
        }

        $order = Order::query()
            ->whereBelongsTo($customer)
            ->where('reference', $order)
            ->firstOrFail();

        return redirect()
            ->route('account.orders.show', ['order' => $order->reference])
            ->with('payment_notice', 'Payment was not completed in this browser session. If a payment went through, Pesapal will update this order after verification.');
    }

    public function ipn(Request $request, OrderPaymentService $payments): JsonResponse
    {
        $notificationType = $request->query('OrderNotificationType');
        $reference = $request->query('OrderMerchantReference');
        $trackingId = $request->query('OrderTrackingId');
        $response = [
            'orderNotificationType' => is_string($notificationType) ? $notificationType : 'IPNCHANGE',
            'orderTrackingId' => is_string($trackingId) ? $trackingId : '',
            'orderMerchantReference' => is_string($reference) ? $reference : '',
            'status' => 500,
        ];

        if (
            ($notificationType !== null && $notificationType !== 'IPNCHANGE')
            || ! is_string($reference)
            || ! Str::isUuid($reference)
            || ! is_string($trackingId)
            || ! Str::isUuid($trackingId)
        ) {
            return response()->json($response, 503);
        }

        $order = Order::query()->where('reference', strtolower($reference))->first();

        if ($order === null) {
            return response()->json($response, 503);
        }

        try {
            $payments->verify($order, $trackingId);
        } catch (\InvalidArgumentException|\RuntimeException|\UnexpectedValueException $exception) {
            return response()->json($response, 503);
        }

        $response['status'] = 200;

        return response()->json($response);
    }
}
