<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'activeProducts' => Product::query()->where('is_published', true)->count(),
            'draftProducts' => Product::query()->where('is_published', false)->count(),
            'registeredCustomers' => User::query()->where('is_admin', false)->count(),
            'lowStockProducts' => Product::query()
                ->whereNotNull('stock_quantity')
                ->where('stock_quantity', '<=', 3)
                ->count(),
        ]);
    }
}
