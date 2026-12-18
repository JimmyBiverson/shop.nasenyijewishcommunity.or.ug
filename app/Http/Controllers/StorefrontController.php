<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    public function home(): View
    {
        $featuredProducts = Product::query()
            ->where('is_published', true)
            ->where('is_featured', true)
            ->orderBy('name')
            ->limit(4)
            ->get();

        return view('welcome', [
            'featuredProducts' => $featuredProducts,
            'heroProduct' => $featuredProducts->first(),
            'showcaseProducts' => Product::query()
                ->where('is_published', true)
                ->orderByDesc('is_featured')
                ->orderBy('name')
                ->limit(4)
                ->get(),
            'collectionCategories' => Product::query()
                ->where('is_published', true)
                ->distinct()
                ->orderBy('category')
                ->pluck('category'),
        ]);
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:120'],
            'sort' => ['nullable', Rule::in(['featured', 'newest', 'price_asc', 'price_desc', 'name'])],
        ]);

        $products = Product::query()->where('is_published', true);
        $search = trim($filters['q'] ?? '');

        if ($search !== '') {
            $products->where(function (Builder $query) use ($search): void {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('short_description', 'like', '%'.$search.'%');
            });
        }

        if (($filters['category'] ?? '') !== '') {
            $products->where('category', $filters['category']);
        }

        $sort = $filters['sort'] ?? 'featured';

        match ($sort) {
            'newest' => $products->orderByDesc('created_at')->orderByDesc('id'),
            'price_asc' => $products->orderByRaw('COALESCE(sale_price, price) asc')->orderBy('id'),
            'price_desc' => $products->orderByRaw('COALESCE(sale_price, price) desc')->orderBy('id'),
            'name' => $products->orderBy('name'),
            default => $products->orderByDesc('is_featured')->orderBy('name'),
        };

        return view('store.index', [
            'products' => $products->paginate(12)->withQueryString(),
            'categories' => Product::query()
                ->where('is_published', true)
                ->distinct()
                ->orderBy('category')
                ->pluck('category'),
            'filters' => [
                'q' => $search,
                'category' => $filters['category'] ?? '',
                'sort' => $sort,
            ],
        ]);
    }

    public function show(Product $product): View
    {
        abort_unless($product->is_published, 404);

        $relatedProducts = Product::query()
            ->where('is_published', true)
            ->where('category', $product->category)
            ->where('id', '!=', $product->getKey())
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->limit(4)
            ->get();

        return view('store.show', compact('product', 'relatedProducts'));
    }

    public function sitemap(): Response
    {
        return response()
            ->view('seo.sitemap', [
                'products' => Product::query()
                    ->where('is_published', true)
                    ->orderBy('slug')
                    ->get(['slug', 'updated_at']),
            ])
            ->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
