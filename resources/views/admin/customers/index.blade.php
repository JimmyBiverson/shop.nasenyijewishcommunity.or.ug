@extends('layouts.admin')

@section('title', 'Customers | Nasenyi Store Administration')

@section('content')
<header class="admin-page-heading">
    <div>
        <p class="eyebrow">Customers</p>
        <h1>Registered customers</h1>
        <p>Customer accounts created for the Nasenyi store.</p>
    </div>
</header>

<form class="admin-search" action="{{ route('admin.customers.index') }}" method="GET">
    <label class="sr-only" for="customer-search">Search customers</label>
    <input id="customer-search" name="q" type="search" value="{{ $search }}" placeholder="Search by name or email">
    <button class="outline-button" type="submit">Search</button>
</form>

<div class="admin-table-wrap">
    <table class="admin-table">
        <thead><tr><th>Customer</th><th>Email</th><th>Registered</th></tr></thead>
        <tbody>
            @forelse ($customers as $customer)
                <tr>
                    <td>{{ $customer->name }}</td>
                    <td>{{ $customer->email }}</td>
                    <td>{{ $customer->created_at->format('M j, Y') }}</td>
                </tr>
            @empty
                <tr><td colspan="3">No customer accounts match your search.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="pagination-wrap">{{ $customers->links() }}</div>
@endsection
