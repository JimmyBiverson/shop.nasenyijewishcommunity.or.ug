@extends('layouts.store')

@section('title', 'Your bag | Nasenyi Jewish Community')

@section('content')
<main class="page-content cart-page">
    <div class="page-kicker"><a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span><span>Your bag</span></div>
    <header class="shop-heading">
        <div>
            <p class="eyebrow">Your selection</p>
            <h1>Your bag</h1>
        </div>
        <a class="text-link" href="{{ route('shop.index') }}">Continue shopping <span aria-hidden="true">→</span></a>
    </header>

    @if ($errors->has('cart'))
        <p class="notice notice-error" role="alert">{{ $errors->first('cart') }}</p>
    @endif
    @if ($errors->has('checkout'))
        <p class="notice notice-error" role="alert">{{ $errors->first('checkout') }}</p>
    @endif
    @if (session('success'))
        <p class="notice notice-success" role="status">{{ session('success') }}</p>
    @endif
    @if ($unavailableCount > 0)
        <p class="notice notice-error" role="alert">{{ $unavailableCount }} item(s) in your bag are no longer available and are not included in the subtotal.</p>
    @endif
    @if ($currencyMismatch)
        <p class="notice notice-error" role="alert">Pesapal accepts one currency per payment. Remove items in other currencies before checkout.</p>
    @endif

    @if (count($items) > 0)
        <div class="cart-layout">
            <div class="cart-items">
                @foreach ($items as $item)
                    <article class="cart-item">
                        <a class="cart-item-image" href="{{ route('products.show', ['product' => $item['product']->slug]) }}">
                            @if ($item['product']->image_url)
                                <img src="{{ $item['product']->image_url }}" alt="{{ $item['product']->image_alt ?: $item['product']->name }}" width="1024" height="1024">
                            @endif
                        </a>
                        <div class="cart-item-copy">
                            <p class="product-category">{{ $item['product']->category }}</p>
                            <h2><a href="{{ route('products.show', ['product' => $item['product']->slug]) }}">{{ $item['product']->name }}</a></h2>
                            @if ($item['option'])
                                <p>{{ $item['option']['label'] }}</p>
                            @endif
                            <strong>{{ $item['unit_price'] }}</strong>
                        </div>
                        <form class="cart-quantity-form" action="{{ route('cart.update', ['cartKey' => $item['cart_key']]) }}" method="POST">
                            @csrf
                            @method('PATCH')
                            <label class="sr-only" for="quantity-{{ $loop->index }}">Quantity</label>
                            <input id="quantity-{{ $loop->index }}" type="number" name="quantity" value="{{ $item['quantity'] }}" min="1" max="99">
                            <button class="text-action" type="submit">Update</button>
                        </form>
                        <strong class="cart-line-total">{{ $item['line_total'] }}</strong>
                        <form action="{{ route('cart.destroy', ['cartKey' => $item['cart_key']]) }}" method="POST">
                            @csrf
                            @method('DELETE')
                            <button class="remove-item" type="submit">Remove</button>
                        </form>
                    </article>
                @endforeach
            </div>

            <aside class="cart-summary">
                <p class="eyebrow">Order summary</p>
                <div class="summary-row"><span>Subtotal</span><strong>{{ $subtotal }}</strong></div>
                @if (! $currencyMismatch)
                    <a class="primary-button" href="{{ route('checkout.show') }}">Continue to checkout</a>
                @endif
                <p class="summary-note">Checkout is available when the administrator has saved Pesapal and matching delivery-area settings.</p>
                <a class="outline-button" href="{{ route('shop.index') }}">Continue shopping</a>
            </aside>
        </div>
    @else
        <section class="empty-cart">
            <p class="eyebrow">Nothing in your bag yet</p>
            <h2>Find something meaningful.</h2>
            <a class="primary-button" href="{{ route('shop.index') }}">Explore the collection</a>
        </section>
    @endif
</main>
@endsection
