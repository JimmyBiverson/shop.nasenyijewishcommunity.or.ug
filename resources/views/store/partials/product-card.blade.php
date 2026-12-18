<article class="product-tile">
    <a class="product-image-wrap" href="{{ route('products.show', ['product' => $product->slug]) }}">
        @if ($product->image_url)
            <img
                src="{{ $product->image_url }}"
                alt="{{ $product->image_alt ?: $product->name }}"
                width="1024"
                height="1024"
                loading="lazy"
                decoding="async"
            >
        @else
            <span class="product-image-placeholder" role="img" aria-label="{{ $product->name }}">Nasenyi</span>
        @endif
        @if ($product->isOnSale())
            <span class="product-label">Sale</span>
        @endif
    </a>
    <div class="product-meta">
        <div>
            <p class="product-category">{{ $product->category }}</p>
            <h3><a href="{{ route('products.show', ['product' => $product->slug]) }}">{{ $product->name }}</a></h3>
        </div>
        <div class="product-price-block">
            @if ($product->isOnSale())
                <del>{{ $product->regularPriceLabel() }}</del>
            @endif
            <strong>{{ $product->priceLabel() }}</strong>
        </div>
    </div>
    <div class="product-card-action">
        @if ($product->canBePurchasedWithoutOptions())
            @auth
                <form action="{{ route('cart.store', ['product' => $product->id]) }}" method="POST">
                    @csrf
                    <input type="hidden" name="quantity" value="1">
                    <button class="text-action" type="submit">Add to bag <span aria-hidden="true">+</span></button>
                </form>
            @else
                <a class="text-action" href="{{ route('register') }}">Create an account to shop <span aria-hidden="true">→</span></a>
            @endauth
        @else
            <a class="text-action" href="{{ route('products.show', ['product' => $product->slug]) }}">Select options <span aria-hidden="true">→</span></a>
        @endif
    </div>
</article>
