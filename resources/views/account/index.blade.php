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
        <p>Account registration is ready. Order history will appear here once secure store checkout is enabled.</p>
        <div class="account-actions">
            <a class="outline-button" href="{{ route('shop.index') }}">Continue shopping</a>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button class="text-action" type="submit">Sign out</button>
            </form>
        </div>
    </section>
</main>
@endsection
