@extends('layouts.store')

@section('title', 'Checkout | Nasenyi Jewish Community')

@section('content')
<main class="page-content checkout-page">
    <div class="page-kicker"><a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span><a href="{{ route('cart.index') }}">Your bag</a><span aria-hidden="true">/</span><span>Checkout</span></div>
    <header class="shop-heading">
        <div>
            <p class="eyebrow">Secure checkout</p>
            <h1>Delivery details</h1>
        </div>
    </header>

    @if ($errors->any())
        <div class="notice notice-error" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="cart-layout">
        <form class="stacked-form checkout-form" action="{{ route('checkout.store') }}" method="POST">
            @csrf
            <h2>Where should we deliver?</h2>
            <label for="delivery_zone">Delivery area</label>
            <select id="delivery_zone" name="delivery_zone" data-currency="{{ $quote['currency'] }}" data-subtotal-cents="{{ $quote['subtotal_cents'] }}" required>
                <option value="" disabled @selected(old('delivery_zone', $zones[0]['id']) === '')>Choose your delivery area</option>
                @foreach ($zones as $zone)
                    <option value="{{ $zone['id'] }}" data-fee-cents="{{ (int) round((float) $zone['fee'] * 100) }}" @selected(old('delivery_zone', $zones[0]['id']) === $zone['id'])>
                        {{ $zone['area'] }} ({{ $zone['country_code'] }}) — {{ $zone['currency'] }} {{ number_format((float) $zone['fee'], 2) }} delivery
                    </option>
                @endforeach
            </select>

            <label for="recipient_name">Recipient name</label>
            <input id="recipient_name" type="text" name="recipient_name" value="{{ old('recipient_name', auth()->user()->name) }}" maxlength="120" autocomplete="name" required>
            <label for="phone_number">Phone number</label>
            <input id="phone_number" type="tel" name="phone_number" value="{{ old('phone_number') }}" maxlength="40" autocomplete="tel" required>
            <label for="address_line_1">Address line 1</label>
            <input id="address_line_1" type="text" name="address_line_1" value="{{ old('address_line_1') }}" maxlength="255" autocomplete="address-line1" required>
            <label for="address_line_2">Address line 2 <span class="optional-label">Optional</span></label>
            <input id="address_line_2" type="text" name="address_line_2" value="{{ old('address_line_2') }}" maxlength="255" autocomplete="address-line2">
            <label for="city">Town / city</label>
            <input id="city" type="text" name="city" value="{{ old('city') }}" maxlength="120" autocomplete="address-level2" required>
            <label for="delivery_note">Delivery instructions <span class="optional-label">Optional</span></label>
            <textarea id="delivery_note" name="delivery_note" rows="3" maxlength="500">{{ old('delivery_note') }}</textarea>

            <section class="checkout-terms" aria-labelledby="fulfillment-terms-heading">
                <h2 id="fulfillment-terms-heading">Delivery and refund terms</h2>
                <p>{{ $fulfillmentTerms }}</p>
            </section>
            <label class="checkbox-label">
                <input type="checkbox" name="terms_accepted" value="1" @checked(old('terms_accepted')) required>
                I have read and agree to the delivery and refund terms above.
            </label>
            <button class="primary-button" type="submit">Continue to Pesapal</button>
        </form>

        <aside class="cart-summary">
            <p class="eyebrow">Order summary</p>
            @foreach ($quote['items'] as $item)
                <div class="summary-row">
                    <span>{{ $item['product']->name }}@if ($item['option_label']) — {{ $item['option_label'] }}@endif × {{ $item['quantity'] }}</span>
                    <strong>{{ $item['line_total'] }}</strong>
                </div>
            @endforeach
            <div class="summary-row"><span>Subtotal</span><strong>{{ $quote['subtotal'] }}</strong></div>
            <div class="summary-row"><span>Delivery</span><strong id="checkout-delivery-fee">{{ $quote['currency'] }} {{ number_format((float) $zones[0]['fee'], 2) }}</strong></div>
            <div class="summary-row"><span>Total</span><strong id="checkout-total">{{ $quote['currency'] }} {{ number_format(($quote['subtotal_cents'] + (int) round((float) $zones[0]['fee'] * 100)) / 100, 2) }}</strong></div>
            <a class="text-link" href="{{ route('cart.index') }}">Return to your bag</a>
        </aside>
    </div>
</main>
<script>
    const deliveryZone = document.getElementById('delivery_zone');
    const deliveryFee = document.getElementById('checkout-delivery-fee');
    const checkoutTotal = document.getElementById('checkout-total');

    function updateCheckoutTotal() {
        const selectedOption = deliveryZone.options[deliveryZone.selectedIndex];

        if (!selectedOption || !selectedOption.dataset.feeCents) {
            return;
        }

        const currency = deliveryZone.dataset.currency;
        const subtotalCents = Number(deliveryZone.dataset.subtotalCents);
        const feeCents = Number(selectedOption.dataset.feeCents);
        const formatAmount = (cents) => `${currency} ${(cents / 100).toLocaleString(undefined, {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        })}`;

        deliveryFee.textContent = formatAmount(feeCents);
        checkoutTotal.textContent = formatAmount(subtotalCents + feeCents);
    }

    deliveryZone.addEventListener('change', updateCheckoutTotal);
    updateCheckoutTotal();
</script>
@endsection
