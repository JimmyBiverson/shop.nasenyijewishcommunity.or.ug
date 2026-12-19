@extends('layouts.store')

@section('title', 'Order history | Nasenyi Jewish Community')

@section('content')
<main class="page-content account-page">
    <div class="page-kicker"><a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span><a href="{{ route('account') }}">Your account</a><span aria-hidden="true">/</span><span>Orders</span></div>
    <header class="shop-heading">
        <div>
            <p class="eyebrow">Your Nasenyi account</p>
            <h1>Order history</h1>
        </div>
        <a class="text-link" href="{{ route('shop.index') }}">Continue shopping</a>
    </header>
    @if ($orders->isEmpty())
        <section class="empty-cart">
            <p class="eyebrow">No orders yet</p>
            <h2>Your orders will appear here.</h2>
            <a class="primary-button" href="{{ route('shop.index') }}">Explore the collection</a>
        </section>
    @else
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Order</th><th>Date</th><th>Items</th><th>Total</th><th>Payment</th><th></th></tr></thead>
                <tbody>
                    @foreach ($orders as $order)
                        <tr>
                            <td>{{ $order->reference }}</td>
                            <td>{{ $order->created_at->format('M j, Y') }}</td>
                            <td>{{ $order->items_count }}</td>
                            <td>{{ $order->currency }} {{ number_format((float) $order->total, 2) }}</td>
                            <td>{{ str_replace('_', ' ', ucfirst($order->payment_status)) }}</td>
                            <td><a class="text-link" href="{{ route('account.orders.show', ['order' => $order->reference]) }}">View</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $orders->links() }}
    @endif
</main>
@endsection
