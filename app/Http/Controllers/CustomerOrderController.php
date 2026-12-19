<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerOrderController extends Controller
{
    public function index(Request $request): View
    {
        return view('account.orders.index', [
            'orders' => Order::query()
                ->whereBelongsTo($request->user())
                ->withCount('items')
                ->latest()
                ->paginate(15),
        ]);
    }

    public function show(Request $request, string $order): View
    {
        $order = Order::query()
            ->whereBelongsTo($request->user())
            ->with('items')
            ->where('reference', $order)
            ->firstOrFail();

        return view('account.orders.show', ['order' => $order]);
    }
}
