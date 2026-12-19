@extends('layouts.admin')

@section('title', 'Overview | Nasenyi Store Administration')

@section('content')
<header class="admin-page-heading">
    <div>
        <p class="eyebrow">Overview</p>
        <h1>Store dashboard</h1>
        <p>Live catalogue and customer figures for the Nasenyi online store.</p>
    </div>
    <a class="primary-button" href="{{ route('admin.products.create') }}">Add product</a>
</header>

<section class="admin-stats" aria-label="Store statistics">
    <article class="admin-stat"><span>Published products</span><strong>{{ number_format($activeProducts) }}</strong></article>
    <article class="admin-stat"><span>Draft products</span><strong>{{ number_format($draftProducts) }}</strong></article>
    <article class="admin-stat"><span>Registered customers</span><strong>{{ number_format($registeredCustomers) }}</strong></article>
    <article class="admin-stat"><span>Low-stock products</span><strong>{{ number_format($lowStockProducts) }}</strong></article>
    <article class="admin-stat"><span>Total orders</span><strong>{{ number_format($totalOrders) }}</strong></article>
    <article class="admin-stat"><span>Awaiting payment</span><strong>{{ number_format($pendingOrders) }}</strong></article>
</section>

<section class="admin-empty-panel">
    <p class="eyebrow">Sales overview</p>
    <h2>Verified revenue</h2>
    @if ($revenueByCurrency->isEmpty())
        <p>No Pesapal payments have been verified yet.</p>
    @else
        @foreach ($revenueByCurrency as $revenue)
            <p><strong>{{ $revenue->currency }} {{ number_format((float) $revenue->revenue, 2) }}</strong></p>
        @endforeach
    @endif
</section>

<section class="admin-quick-actions">
    <h2>Quick actions</h2>
    <div>
        <a href="{{ route('admin.products.create') }}">Add a product <span aria-hidden="true">→</span></a>
        <a href="{{ route('admin.products.index') }}">Manage products <span aria-hidden="true">→</span></a>
        <a href="{{ route('admin.customers.index') }}">View customers <span aria-hidden="true">→</span></a>
        <a href="{{ route('admin.orders.index') }}">Manage orders <span aria-hidden="true">→</span></a>
    </div>
</section>
@endsection
