<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveProductRequest;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($validated['q'] ?? '');
        $products = Product::query()->when($search !== '', function (Builder $query) use ($search): void {
            $query->where(function (Builder $productQuery) use ($search): void {
                $productQuery->where('name', 'like', '%'.$search.'%')
                    ->orWhere('sku', 'like', '%'.$search.'%');
            });
        });

        return view('admin.products.index', [
            'products' => $products->orderBy('name')->paginate(20)->withQueryString(),
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form', [
            'product' => new Product,
            'variantsText' => '',
        ]);
    }

    public function store(SaveProductRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $image = $data['image'] ?? null;
        unset($data['image']);
        unset($data['variants']);
        $data['price_max'] = $data['price_max'] ?? null;
        $data['options'] = $data['options'] === [] ? null : $data['options'];
        $data['is_published'] = $request->boolean('is_published');
        $data['is_featured'] = $request->boolean('is_featured');

        if ($image !== null) {
            $imagePath = $image->store('product-uploads', 'public');

            if (! is_string($imagePath)) {
                throw new \RuntimeException('The product image could not be stored.');
            }

            $data['image_path'] = $imagePath;
        }

        Product::query()->create($data);

        return redirect()->route('admin.products.index')->with('success', 'Product added.');
    }

    public function edit(Product $product): View
    {
        return view('admin.products.form', [
            'product' => $product,
            'variantsText' => collect($product->purchaseOptions())
                ->map(fn (array $option): string => $option['label'].' | '.$option['price'].' | '.($option['stock_quantity'] ?? ''))
                ->implode("\n"),
        ]);
    }

    public function update(SaveProductRequest $request, Product $product): RedirectResponse
    {
        $data = $request->validated();
        $image = $data['image'] ?? null;
        unset($data['image']);
        unset($data['variants']);
        $data['price_max'] = $data['price_max'] ?? null;
        $data['options'] = $data['options'] === [] ? null : $data['options'];
        $data['is_published'] = $request->boolean('is_published');
        $data['is_featured'] = $request->boolean('is_featured');

        if ($image !== null) {
            $imagePath = $image->store('product-uploads', 'public');

            if (! is_string($imagePath)) {
                throw new \RuntimeException('The product image could not be stored.');
            }

            $oldImagePath = $product->image_path;
            $data['image_path'] = $imagePath;
            $product->update($data);

            if ($oldImagePath !== null && str_starts_with($oldImagePath, 'product-uploads/')) {
                Storage::disk('public')->delete($oldImagePath);
            }
        } else {
            $product->update($data);
        }

        return redirect()->route('admin.products.index')->with('success', 'Product updated.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Product archived.');
    }
}
