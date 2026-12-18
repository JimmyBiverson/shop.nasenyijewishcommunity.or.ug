@extends('layouts.admin')

@section('title', 'Products | Nasenyi Store Administration')

@section('content')
<header class="admin-page-heading">
    <div>
        <p class="eyebrow">Catalogue</p>
        <h1>Products</h1>
        <p>Manage product details, pricing, images and availability.</p>
    </div>
    <a class="primary-button" href="{{ route('admin.products.create') }}">Add product</a>
</header>

<form class="admin-search" action="{{ route('admin.products.index') }}" method="GET">
    <label class="sr-only" for="product-search">Search products</label>
    <input id="product-search" name="q" type="search" value="{{ $search }}" placeholder="Search by name or SKU">
    <button class="outline-button" type="submit">Search</button>
</form>

<div class="admin-table-wrap">
    <table class="admin-table">
        <thead>
            <tr><th>Product</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr>
        </thead>
        <tbody>
            @forelse ($products as $product)
                <tr>
                    <td>
                        <div class="admin-product-cell">
                            @if ($product->image_url)
                                <img src="{{ $product->image_url }}" alt="" width="56" height="56" loading="lazy">
                            @endif
                            <span>{{ $product->name }}</span>
                        </div>
                    </td>
                    <td>{{ $product->category }}</td>
                    <td>{{ $product->priceLabel() }}</td>
                    <td>{{ $product->stock_quantity === null ? 'Not tracked' : $product->stock_quantity }}</td>
                    <td><span class="status-pill {{ $product->is_published ? 'status-live' : 'status-draft' }}">{{ $product->is_published ? 'Published' : 'Draft' }}</span></td>
                    <td><a class="text-action" href="{{ route('admin.products.edit', ['product' => $product->id]) }}">Edit</a></td>
                </tr>
            @empty
                <tr><td colspan="6">No products match your search.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="pagination-wrap">{{ $products->links() }}</div>
@endsection
