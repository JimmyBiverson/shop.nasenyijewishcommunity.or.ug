@extends('layouts.store')

@section('title', 'Shop | Nasenyi Jewish Community')
@section('meta_description', 'Browse handcrafted kippahs and creations from the Nasenyi Jewish Community.')

@section('content')
<main class="page-content shop-page">
    <div class="page-kicker"><a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span><span>Shop</span></div>
    <header class="shop-heading">
        <div>
            <p class="eyebrow">Nasenyi collection</p>
            <h1>Explore our collection</h1>
            <p>Thoughtful handcrafted pieces, made in Uganda.</p>
        </div>
        <p class="product-count">{{ $products->total() }} products</p>
    </header>

    <form class="filter-bar" action="{{ route('shop.index') }}" method="GET">
        <label>
            <span>Search</span>
            <input type="search" name="q" value="{{ $filters['q'] }}" placeholder="Search products">
        </label>
        <label>
            <span>Category</span>
            <select name="category">
                <option value="">All categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category }}" @selected($filters['category'] === $category)>{{ $category }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span>Sort by</span>
            <select name="sort">
                <option value="featured" @selected($filters['sort'] === 'featured')>Featured</option>
                <option value="newest" @selected($filters['sort'] === 'newest')>Recently added</option>
                <option value="price_asc" @selected($filters['sort'] === 'price_asc')>Price: low to high</option>
                <option value="price_desc" @selected($filters['sort'] === 'price_desc')>Price: high to low</option>
                <option value="name" @selected($filters['sort'] === 'name')>Alphabetical</option>
            </select>
        </label>
        <button class="outline-button" type="submit">Apply filters</button>
    </form>

    <div class="product-grid shop-grid">
        @forelse ($products as $product)
            @include('store.partials.product-card', ['product' => $product])
        @empty
            <p class="empty-state">No products match these filters. Try another search or category.</p>
        @endforelse
    </div>

    <div class="pagination-wrap">{{ $products->links() }}</div>
</main>
@endsection
