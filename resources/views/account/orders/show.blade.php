@extends('layouts.store')

@section('title', 'Order '.$order->reference.' | Nasenyi Jewish Community')

@section('content')
<main class="page-content account-page">
    <div class="page-kicker"><a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span><a href="{{ route('account.orders.index') }}">Orders</a><span aria-hidden="true">/</span><span>{{ $order->reference }}</span></div>
    <header class="shop-heading">
        <div>
            <p class="eyebrow">Order details</p>
            <h1>{{ $order->reference }}</h1>
        </div>
        <a class="text-link" href="{{ route('account.orders.index') }}">All orders</a>
    </header>

    @if ($errors->has('payment'))
        <p class="notice notice-error" role="alert">{{ $errors->first('payment') }}</p>
    @endif
    @if (session('payment_notice'))
        <p class="notice notice-error" role="status">{{ session('payment_notice') }}</p>
    @endif

    <section class="account-card">
        <p><strong>Payment:</strong> {{ str_replace('_', ' ', ucfirst($order->payment_status)) }}</p>
        <p><strong>Fulfilment:</strong> {{ str_replace('_', ' ', ucfirst($order->fulfillment_status)) }}</p>
        @if ($order->paid_at)
            <p><strong>Paid:</strong> {{ $order->paid_at->format('M j, Y H:i') }}</p>
        @endif
        <p><strong>Delivery area:</strong> {{ $order->delivery_zone }}, {{ $order->city }}</p>
        <p><strong>Recipient:</strong> {{ $order->recipient_name }} · {{ $order->phone_number }}</p>
        <p><strong>Address:</strong> {{ $order->address_line_1 }}@if ($order->address_line_2), {{ $order->address_line_2 }}@endif</p>
        <p><strong>Terms accepted at checkout:</strong> {{ $order->fulfillment_terms }}</p>
        <div class="cart-items">
            @foreach ($order->items as $item)
                <article class="cart-item">
                    <div class="cart-item-copy">
                        <h2>{{ $item->product_name }}</h2>
                        @if ($item->option_label)
                            <p>{{ $item->option_label }}</p>
                        @endif
                        <p>{{ $item->quantity }} × {{ $order->currency }} {{ number_format((float) $item->unit_price, 2) }}</p>
                    </div>
                    <strong class="cart-line-total">{{ $order->currency }} {{ number_format((float) $item->line_total, 2) }}</strong>
                </article>
            @endforeach
        </div>
        <div class="summary-row"><span>Subtotal</span><strong>{{ $order->currency }} {{ number_format((float) $order->subtotal, 2) }}</strong></div>
        <div class="summary-row"><span>Delivery</span><strong>{{ $order->currency }} {{ number_format((float) $order->delivery_fee, 2) }}</strong></div>
        <div class="summary-row"><span>Total</span><strong>{{ $order->currency }} {{ number_format((float) $order->total, 2) }}</strong></div>
        @if ($order->payment_status === 'pending' && $order->payment_url)
            <a class="primary-button" href="{{ $order->payment_url }}" rel="nofollow">Continue payment with Pesapal</a>
        @endif
        <a class="outline-button" href="{{ route('shop.index') }}">Continue shopping</a>
    </section>
</main>
@endsection
