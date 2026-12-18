@extends('layouts.store')

@section('title', $product->name.' | Nasenyi Jewish Community')
@section('meta_description', $product->short_description ?: 'A handcrafted Nasenyi creation from Uganda.')
@section('canonical_url', route('products.show', ['product' => $product->slug]))
@section('og_type', 'product')
@section('og_title', $product->name.' | Nasenyi Jewish Community')
@section('og_description', $product->short_description ?: 'A handcrafted Nasenyi creation from Uganda.')
@section('og_image', url($product->image_url ?: asset('social-preview.jpg')))
@section('og_image_alt', $product->image_alt ?: $product->name)
@section('og_image_width', $product->image_url ? '1024' : '1200')
@section('og_image_height', $product->image_url ? '1024' : '630')

@section('content')
<main class="page-content product-page">
    <div class="page-kicker">
        <a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span>
        <a href="{{ route('shop.index') }}">Shop</a><span aria-hidden="true">/</span>
        <span>{{ $product->name }}</span>
    </div>

    <section class="product-detail">
        <div class="product-detail-image">
            @if ($product->image_url)
                <img
                    src="{{ $product->image_url }}"
                    alt="{{ $product->image_alt ?: $product->name }}"
                    width="1024"
                    height="1024"
                    fetchpriority="high"
                >
            @else
                <span class="product-image-placeholder" role="img" aria-label="{{ $product->name }}">Nasenyi</span>
            @endif
        </div>
        <div class="product-detail-copy">
            <p class="eyebrow">{{ $product->category }}</p>
            <h1>{{ $product->name }}</h1>
            <div class="detail-price">
                @if ($product->isOnSale())
                    <del>{{ $product->regularPriceLabel() }}</del>
                @endif
                <strong>{{ $product->priceLabel() }}</strong>
            </div>
            <p class="product-description">{{ $product->short_description }}</p>

            @if (auth()->check() && $product->options)
                <form class="purchase-form" action="{{ route('cart.store', ['product' => $product->id]) }}" method="POST">
                    @csrf
                    <label for="product-option">Choose an option</label>
                    <select id="product-option" name="option" required>
                        <option value="">Select size and colour</option>
                        @foreach ($product->purchaseOptions() as $index => $option)
                            <option value="{{ $index }}" @disabled(isset($option['stock_quantity']) && $option['stock_quantity'] === 0)>
                                {{ $option['label'] }} — {{ $product->priceLabelFor($option['price']) }}
                            </option>
                        @endforeach
                    </select>
                    <label for="product-quantity">Quantity</label>
                    <input id="product-quantity" type="number" name="quantity" value="1" min="1" max="99" required>
                    <button class="primary-button" type="submit">Add to bag</button>
                </form>
            @elseif (auth()->check() && $product->stock_quantity === 0)
                <p class="stock-message">Currently out of stock.</p>
            @elseif (auth()->check())
                <form class="purchase-form" action="{{ route('cart.store', ['product' => $product->id]) }}" method="POST">
                    @csrf
                    <label for="product-quantity">Quantity</label>
                    <input id="product-quantity" type="number" name="quantity" value="1" min="1" max="{{ $product->stock_quantity ?? 99 }}" required>
                    <button class="primary-button" type="submit">Add to bag</button>
                </form>
            @else
                <div class="purchase-form">
                    <a class="primary-button" href="{{ route('register') }}">Create an account to shop</a>
                    <p class="auth-switch">Already have an account? <a href="{{ route('login') }}">Sign in</a></p>
                </div>
            @endif

            @if ($product->stock_quantity !== null)
                <p class="stock-message">{{ $product->stock_quantity > 0 ? $product->stock_quantity.' available' : 'Currently out of stock.' }}</p>
            @endif

            <div class="product-information">
                <h2>Product details</h2>
                <p>{{ $product->description ?: $product->short_description }}</p>
            </div>
        </div>
    </section>

    @if ($relatedProducts->isNotEmpty())
        <section class="related-products">
            <header class="section-heading">
                <p class="eyebrow">Keep exploring</p>
                <h2>More from {{ $product->category }}</h2>
            </header>
            <div class="product-grid">
                @foreach ($relatedProducts as $relatedProduct)
                    @include('store.partials.product-card', ['product' => $relatedProduct])
                @endforeach
            </div>
        </section>
    @endif
</main>
@endsection
