@extends('layouts.admin')

@php($isEditing = $product->exists)
@section('title', ($isEditing ? 'Edit product' : 'Add product').' | Nasenyi Store Administration')

@section('content')
<header class="admin-page-heading">
    <div>
        <p class="eyebrow">Catalogue</p>
        <h1>{{ $isEditing ? 'Edit product' : 'Add a product' }}</h1>
        <p>Enter the product details shown to customers.</p>
    </div>
    <a class="outline-button" href="{{ route('admin.products.index') }}">Back to products</a>
</header>

@if ($errors->any())
    <div class="notice notice-error" role="alert">
        @foreach ($errors->all() as $error)
            <p>{{ $error }}</p>
        @endforeach
    </div>
@endif

<form
    class="admin-product-form"
    action="{{ $isEditing ? route('admin.products.update', ['product' => $product->id]) : route('admin.products.store') }}"
    method="POST"
    enctype="multipart/form-data"
>
    @csrf
    @if ($isEditing)
        @method('PUT')
    @endif

    <div class="form-section">
        <h2>Product information</h2>
        <div class="form-grid">
            <label>Product name
                <input type="text" name="name" value="{{ old('name', $product->name) }}" maxlength="160" required>
            </label>
            <label>Product slug
                <input type="text" name="slug" value="{{ old('slug', $product->slug) }}" maxlength="180" required>
            </label>
            <label>SKU <span class="optional-label">Optional</span>
                <input type="text" name="sku" value="{{ old('sku', $product->sku) }}" maxlength="100">
            </label>
            <label>Category
                <input type="text" name="category" list="store-categories" value="{{ old('category', $product->category) }}" maxlength="120" required>
                <datalist id="store-categories">
                    <option value="Designer Crafts"></option>
                    <option value="Ground Crafts"></option>
                </datalist>
            </label>
            <label>Currency
                <input type="text" name="currency" value="{{ old('currency', $product->currency ?: 'USD') }}" maxlength="3" pattern="[A-Z]{3}" autocomplete="off" required>
                <span class="settings-hint">Use a three-letter ISO currency code accepted by the shop’s Pesapal merchant, such as USD or UGX.</span>
            </label>
        </div>
        <label>Short description
            <textarea name="short_description" rows="3" maxlength="500">{{ old('short_description', $product->short_description) }}</textarea>
        </label>
        <label>Full description <span class="optional-label">Optional</span>
            <textarea name="description" rows="5" maxlength="10000">{{ old('description', $product->description) }}</textarea>
        </label>
    </div>

    <div class="form-section">
        <h2>Pricing and inventory</h2>
        <div class="form-grid form-grid-three">
            <label>Regular price
                <input type="number" name="price" value="{{ old('price', $product->price) }}" min="0.01" step="0.01" required>
            </label>
            <label>Sale price <span class="optional-label">Optional</span>
                <input type="number" name="sale_price" value="{{ old('sale_price', $product->sale_price) }}" min="0.01" step="0.01">
            </label>
            <label>Highest option price <span class="optional-label">Optional</span>
                <input type="number" name="price_max" value="{{ old('price_max', $product->price_max) }}" min="0.01" step="0.01">
            </label>
            <label>Stock quantity <span class="optional-label">Leave blank if stock is not tracked</span>
                <input type="number" name="stock_quantity" value="{{ old('stock_quantity', $product->stock_quantity) }}" min="0" step="1">
            </label>
        </div>
        <label>Product options <span class="optional-label">One per line: Option label | Price | Stock (optional)</span>
            <textarea name="variants" rows="5" placeholder="Small / Black | 6.00 |&#10;Small / Blue | 6.00 |&#10;Medium / Black | 9.00 |&#10;Medium / Blue | 9.00 |">{{ old('variants', $variantsText) }}</textarea>
        </label>
    </div>

    <div class="form-section">
        <h2>Product image</h2>
        @if ($product->image_url)
            <img class="admin-image-preview" src="{{ $product->image_url }}" alt="{{ $product->image_alt ?: $product->name }}">
        @endif
        <label>Upload a product image <span class="optional-label">JPG, PNG or WebP; up to 3 MB; minimum 300 × 300 pixels</span>
            <input type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
        </label>
        <label>Image description
            <input type="text" name="image_alt" value="{{ old('image_alt', $product->image_alt) }}" maxlength="200">
        </label>
    </div>

    <div class="form-section">
        <h2>Visibility</h2>
        <label class="checkbox-label"><input type="checkbox" name="is_published" value="1" @checked(old('is_published', $product->is_published))> Publish this product in the shop</label>
        <label class="checkbox-label"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $product->is_featured))> Feature this product on the homepage</label>
    </div>

    <div class="form-actions">
        <button class="primary-button" type="submit">{{ $isEditing ? 'Save changes' : 'Add product' }}</button>
    </div>
</form>
@if ($isEditing)
    <form class="archive-form" action="{{ route('admin.products.destroy', ['product' => $product->id]) }}" method="POST">
        @csrf
        @method('DELETE')
        <button class="text-action danger-action" type="submit" onclick="return confirm('Archive this product? It will no longer appear in the shop.')">Archive product</button>
    </form>
@endif
@endsection
