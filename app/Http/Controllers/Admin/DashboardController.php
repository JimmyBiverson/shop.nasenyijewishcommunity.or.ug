<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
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
            'totalOrders' => Order::query()->count(),
            'pendingOrders' => Order::query()->where('payment_status', 'pending')->count(),
            'revenueByCurrency' => Order::query()
                ->where('payment_status', 'completed')
                ->selectRaw('currency, SUM(total) as revenue')
                ->groupBy('currency')
                ->orderBy('currency')
                ->get(),
            'lowStockProducts' => Product::query()
                ->whereNotNull('stock_quantity')
                ->where('stock_quantity', '<=', 3)
                ->count(),
        ]);
    }
}
