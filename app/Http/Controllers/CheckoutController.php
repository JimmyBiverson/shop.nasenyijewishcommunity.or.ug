<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\CheckoutService;
use App\Services\PesapalClient;
use App\Services\StoreDeliveryOptions;
use App\Services\StoreMailSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;
use LogicException;
use RuntimeException;
use UnexpectedValueException;

class CheckoutController extends Controller
{
    public function show(
        CheckoutService $checkout,
        PesapalClient $pesapal,
        StoreDeliveryOptions $deliveryOptions,
    ): View|RedirectResponse {
        $quote = $checkout->quote();

        if ($quote['errors'] !== []) {
            return redirect()->route('cart.index')->withErrors(['checkout' => $quote['errors'][0]]);
        }

        if (! $this->checkoutIsReady($pesapal, $deliveryOptions)) {
            return redirect()->route('cart.index')->withErrors([
                'checkout' => 'Online checkout is not ready yet. The administrator must configure Pesapal and delivery terms.',
            ]);
        }

        $zones = $deliveryOptions->zonesForCurrency($quote['currency'] ?? '');

        if ($zones === []) {
            return redirect()->route('cart.index')->withErrors([
                'checkout' => 'No delivery option is configured for the currency in your bag.',
            ]);
        }

        return view('store.checkout', [
            'quote' => $quote,
            'zones' => $zones,
            'fulfillmentTerms' => $deliveryOptions->fulfillmentTerms(),
        ]);
    }

    public function store(
        Request $request,
        CheckoutService $checkout,
        PesapalClient $pesapal,
        StoreDeliveryOptions $deliveryOptions,
        StoreMailSettings $mailSettings,
    ): RedirectResponse {
        if (! $this->checkoutIsReady($pesapal, $deliveryOptions)) {
            return redirect()->route('cart.index')->withErrors([
                'checkout' => 'Online checkout is not ready yet. The administrator must configure Pesapal and delivery terms.',
            ]);
        }

        $quote = $checkout->quote();

        if ($quote['errors'] !== [] || $quote['currency'] === null) {
            return redirect()->route('cart.index')->withErrors([
                'checkout' => $quote['errors'][0] ?? 'Your bag is empty.',
            ]);
        }

        $zones = $deliveryOptions->zonesForCurrency($quote['currency']);

        if ($zones === []) {
            return redirect()->route('cart.index')->withErrors([
                'checkout' => 'No delivery option is configured for the currency in your bag.',
            ]);
        }

        $validated = $request->validate([
            'delivery_zone' => ['required', Rule::in(array_column($zones, 'id'))],
            'recipient_name' => ['required', 'string', 'max:120'],
            'phone_number' => ['required', 'string', 'max:40'],
            'address_line_1' => ['required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:120'],
            'delivery_note' => ['nullable', 'string', 'max:500'],
            'terms_accepted' => ['accepted'],
        ]);
        unset($validated['terms_accepted']);

        $customer = $request->user();

        if (! $customer instanceof User) {
            throw new LogicException('The checkout route requires an authenticated customer.');
        }

        $order = $checkout->createOrder($customer, $validated);

        try {
            $payment = $pesapal->submitOrder($order);
        } catch (InvalidArgumentException|RuntimeException|UnexpectedValueException $exception) {
            $order->update(['payment_status' => 'initiation_failed']);

            return redirect()
                ->route('account.orders.show', ['order' => $order->reference])
                ->withErrors(['payment' => $exception->getMessage()]);
        }

        $order->update([
            'pesapal_tracking_id' => $payment['trackingId'],
            'payment_url' => $payment['checkoutUrl'],
            'payment_status' => 'pending',
        ]);
        $request->session()->forget('cart');
        $mailSettings->sendOrderPlaced($order->load(['user', 'items']));

        return redirect()->away($payment['checkoutUrl']);
    }

    private function checkoutIsReady(PesapalClient $pesapal, StoreDeliveryOptions $deliveryOptions): bool
    {
        return $pesapal->isConfigured()
            && $pesapal->notificationId() !== null
            && $deliveryOptions->isConfigured();
    }
}
