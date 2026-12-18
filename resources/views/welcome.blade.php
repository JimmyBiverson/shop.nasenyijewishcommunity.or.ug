@extends('layouts.store')

@section('title', 'Nasenyi Jewish Community | Handcrafted Kippahs')
@section('meta_description', 'Explore handcrafted kippahs and meaningful creations from the Nasenyi Jewish Community in Uganda.')
@section('canonical_url', route('home'))
@section('header-class', 'home-topbar')

@section('content')
<main id="top">
    <section class="sequence-section" id="sequence-section" aria-label="Featured kippah collection">
        <div class="sequence-sticky">
            <div class="sequence-picture">
                <img
                    id="sequence-image"
                    class="sequence-image"
                    src="{{ asset('frames/optimized/desktop/ezgif-frame-001.jpg') }}"
                    data-desktop-root="{{ asset('frames/optimized/desktop') }}"
                    data-mobile-root="{{ asset('frames/optimized/mobile') }}"
                    alt="Handcrafted kippah collection"
                >
            </div>

            <div class="hero-content" id="hero-content">
                <p class="eyebrow">Handcrafted in Uganda</p>
                <h1>Wear a story.<br><em>Carry a prayer.</em></h1>
                <p class="hero-copy">Distinctive hand-crocheted kippot made with heritage, intention and exceptional detail.</p>
                <div class="hero-actions">
                    <a class="primary-button" href="{{ route('shop.index') }}">Explore the collection</a>
                    <a class="text-button" href="#story">Discover our story</a>
                </div>
            </div>

            <div class="product-card" id="product-card">
                @if ($heroProduct)
                    <p class="eyebrow">Featured from the collection</p>
                    <h2>{{ $heroProduct->name }}</h2>
                    <p class="product-price">{{ $heroProduct->priceLabel() }}</p>
                    @if ($heroProduct->canBePurchasedWithoutOptions())
                        @auth
                            <form action="{{ route('cart.store', ['product' => $heroProduct->id]) }}" method="POST">
                                @csrf
                                <input type="hidden" name="quantity" value="1">
                                <button class="primary-button" type="submit">Add to bag</button>
                            </form>
                        @else
                            <a class="primary-button" href="{{ route('register') }}">Create an account to shop</a>
                        @endauth
                    @else
                        <a class="primary-button" href="{{ route('products.show', ['product' => $heroProduct->slug]) }}">View product</a>
                    @endif
                @else
                    <p class="eyebrow">Nasenyi Jewish Community</p>
                    <h2>Handcrafted with care</h2>
                    <a class="primary-button" href="{{ route('shop.index') }}">Shop the collection</a>
                @endif
            </div>

            <div class="scroll-cue" id="scroll-cue"><span></span> Scroll to discover</div>
        </div>
    </section>

    @if ($showcaseProducts->isNotEmpty())
        <section class="scroll-showcase" id="showcase" aria-labelledby="showcase-heading">
            <header class="showcase-heading reveal">
                <p class="eyebrow">The Nasenyi collection</p>
                <h2 id="showcase-heading">Handmade pieces.<br><em>Stories to carry.</em></h2>
                <p>Move through the collection to discover the detail behind every design.</p>
            </header>

            <div class="showcase-layout">
                <div class="showcase-stage" aria-hidden="true">
                    <div class="showcase-stage-frame">
                        @foreach ($showcaseProducts as $product)
                            @if ($product->image_url)
                                <img
                                    class="showcase-stage-image{{ $loop->first ? ' active' : '' }}"
                                    data-showcase-image="{{ $loop->index }}"
                                    src="{{ $product->image_url }}"
                                    alt=""
                                    width="1024"
                                    height="1024"
                                    loading="{{ $loop->first ? 'eager' : 'lazy' }}"
                                    decoding="async"
                                >
                            @else
                                <div
                                    class="showcase-stage-image showcase-stage-placeholder{{ $loop->first ? ' active' : '' }}"
                                    data-showcase-image="{{ $loop->index }}"
                                >Nasenyi</div>
                            @endif
                        @endforeach
                        <span class="showcase-stamp">Nasenyi · Uganda</span>
                    </div>
                    <div class="showcase-progress" aria-hidden="true">
                        @foreach ($showcaseProducts as $product)
                            <span class="{{ $loop->first ? 'active' : '' }}" data-showcase-progress="{{ $loop->index }}"></span>
                        @endforeach
                    </div>
                </div>

                <div class="showcase-stories">
                    @foreach ($showcaseProducts as $product)
                        <article class="showcase-step" data-showcase-step="{{ $loop->index }}">
                            @if ($product->image_url)
                                <div class="showcase-inline-image">
                                    <img
                                        src="{{ $product->image_url }}"
                                        alt="{{ $product->image_alt ?: $product->name }}"
                                        width="1024"
                                        height="1024"
                                        loading="lazy"
                                        decoding="async"
                                    >
                                </div>
                            @else
                                <div class="showcase-inline-image showcase-inline-placeholder" role="img" aria-label="{{ $product->name }}">Nasenyi</div>
                            @endif
                            <p class="showcase-index">Collection piece <span>{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span></p>
                            <p class="eyebrow">{{ $product->category }}</p>
                            <h3>{{ $product->name }}</h3>
                            <p class="showcase-description">{{ $product->short_description ?: 'A handcrafted Nasenyi design made with care in Uganda.' }}</p>
                            <div class="showcase-buy-row">
                                <strong>{{ $product->priceLabel() }}</strong>
                                <a class="text-link" href="{{ route('products.show', ['product' => $product->slug]) }}">Discover this piece <span aria-hidden="true">→</span></a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="collection-section" id="collection">
        <header class="section-heading reveal">
            <p class="eyebrow">Selected pieces</p>
            <h2>Made one thread at a time</h2>
            <p>Hand-crocheted designs from Nasenyi's current collection.</p>
        </header>
        <div class="product-grid">
            @forelse ($featuredProducts as $product)
                @include('store.partials.product-card', ['product' => $product])
            @empty
                <p class="empty-state">The collection is being prepared. Please visit again soon.</p>
            @endforelse
        </div>
        <div class="section-action">
            <a class="outline-button" href="{{ route('shop.index') }}">Shop all products <span aria-hidden="true">→</span></a>
        </div>
    </section>

    <section class="story-section" id="story">
        <div class="story-image reveal">
            <img
                src="{{ asset('storage/products/12.jpeg') }}"
                alt="Blue hand-crocheted kippah with a white menorah motif"
                width="1024"
                height="1024"
                loading="lazy"
                decoding="async"
            >
        </div>
        <div class="story-copy reveal">
            <p class="eyebrow">Nasenyi · Makor Chayim</p>
            <h2>A living Jewish community in Uganda</h2>
            <p>The Nasenyi Jewish Community – Makor Chayim is part of the Abayudaya Jewish story in eastern Uganda, with roots dating back to 1923. Faith, learning and community life continue across generations.</p>
            <a class="text-link" href="https://nasenyijewishcommunity.or.ug/about-us/">Discover Nasenyi <span aria-hidden="true">→</span></a>
        </div>
    </section>

    <section class="collections-section" id="collections">
        <div class="collection-intro reveal">
            <p class="eyebrow">Find your piece</p>
            <h2>Shop by collection</h2>
            <p>Browse the categories currently available in the Nasenyi store.</p>
        </div>
        <div class="collection-links">
            @foreach ($collectionCategories as $category)
                <a class="collection-link reveal" href="{{ route('shop.index', ['category' => $category]) }}">
                    <span>{{ $category }}</span>
                    <span aria-hidden="true">↗</span>
                </a>
            @endforeach
        </div>
    </section>

    <section class="craft-section" id="craft">
        <div class="craft-content reveal">
            <div>
                <p class="eyebrow">Crafted with purpose</p>
                <h2>Tradition,<br><em>made tangible.</em></h2>
            </div>
            <p class="craft-intro">Each piece in the current collection is presented with its own design and details. Shop Nasenyi creations while supporting creativity and community initiatives.</p>
        </div>
        <div class="craft-steps">
            <article class="reveal"><span>01</span><h3>Choose a design</h3><p>Explore the kippahs and crafts in the current collection.</p></article>
            <article class="reveal"><span>02</span><h3>Find your fit</h3><p>Some products include size or colour options to choose from.</p></article>
            <article class="reveal"><span>03</span><h3>Shop with purpose</h3><p>Your purchase supports creativity and community initiatives.</p></article>
        </div>
    </section>

    <section class="final-cta">
        <p class="eyebrow">Handmade in Uganda</p>
        <h2>Find something meaningful.</h2>
        <a class="primary-button" href="{{ route('shop.index') }}">Explore the collection</a>
    </section>
</main>
@endsection
