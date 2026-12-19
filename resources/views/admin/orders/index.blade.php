@extends('layouts.admin')

@section('title', 'Orders | Nasenyi Store Administration')

@section('content')
<header class="admin-page-heading">
    <div>
        <p class="eyebrow">Store sales</p>
        <h1>Orders</h1>
        <p>Payment status is updated only after Pesapal transaction verification.</p>
    </div>
</header>

@if ($orders->isEmpty())
    <section class="admin-empty-panel">
        <p class="eyebrow">No orders yet</p>
        <h2>Verified orders will appear here.</h2>
    </section>
@else
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr><th>Order</th><th>Customer</th><th>Date</th><th>Items</th><th>Total</th><th>Payment</th><th>Fulfilment</th></tr></thead>
            <tbody>
                @foreach ($orders as $order)
                    <tr>
                        <td>{{ $order->reference }}</td>
                        <td>{{ $order->user->name }}<br><small>{{ $order->user->email }}</small></td>
                        <td>{{ $order->created_at->format('M j, Y H:i') }}</td>
                        <td>{{ $order->items_count }}</td>
                        <td>{{ $order->currency }} {{ number_format((float) $order->total, 2) }}</td>
                        <td>{{ str_replace('_', ' ', ucfirst($order->payment_status)) }}</td>
                        <td>{{ str_replace('_', ' ', ucfirst($order->fulfillment_status)) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    {{ $orders->links() }}
@endif
@endsection
