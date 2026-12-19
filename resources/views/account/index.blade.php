@extends('layouts.store')

@section('title', 'Your account | Nasenyi Jewish Community')

@section('content')
<main class="page-content account-page">
    <div class="page-kicker"><a href="{{ route('home') }}">Home</a><span aria-hidden="true">/</span><span>Your account</span></div>
    <section class="account-card">
        <p class="eyebrow">Your Nasenyi account</p>
        @if (session('success'))
            <p class="notice notice-success" role="status">{{ session('success') }}</p>
        @endif
        @if (session('warning'))
            <p class="notice notice-error" role="alert">{{ session('warning') }}</p>
        @endif
        <h1>Welcome, {{ auth()->user()->name }}</h1>
        <p>{{ auth()->user()->email }}</p>
        <p>Manage your Nasenyi orders and shopping activity here.</p>
        <div class="account-actions">
            <a class="outline-button" href="{{ route('shop.index') }}">Continue shopping</a>
            <a class="outline-button" href="{{ route('account.orders.index') }}">View order history</a>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button class="text-action" type="submit">Sign out</button>
            </form>
        </div>
    </section>
    @if ($orders->isNotEmpty())
        <section class="related-products">
            <header class="section-heading">
                <p class="eyebrow">Recent activity</p>
                <h2>Your recent orders</h2>
            </header>
            <div class="admin-table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Order</th><th>Date</th><th>Total</th><th>Payment</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr>
                                <td>{{ $order->reference }}</td>
                                <td>{{ $order->created_at->format('M j, Y') }}</td>
                                <td>{{ $order->currency }} {{ number_format((float) $order->total, 2) }}</td>
                                <td>{{ str_replace('_', ' ', ucfirst($order->payment_status)) }}</td>
                                <td><a class="text-link" href="{{ route('account.orders.show', ['order' => $order->reference]) }}">View</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</main>
@endsection
