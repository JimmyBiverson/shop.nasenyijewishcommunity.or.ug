<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1a100b">
    <title>@yield('title', 'Store administration | Nasenyi')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-body" data-lenis="off">
    <div class="admin-shell">
        <aside class="admin-sidebar">
            <a class="admin-brand" href="{{ route('admin.dashboard') }}">
                <img src="{{ asset('nasenyi-logo.png') }}" alt="">
                <span><strong>NASENYI</strong><small>Store administration</small></span>
            </a>
            <nav aria-label="Administration">
                <a class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">Overview</a>
                <a class="{{ request()->routeIs('admin.products.*') ? 'active' : '' }}" href="{{ route('admin.products.index') }}">Products</a>
                <a class="{{ request()->routeIs('admin.customers.*') ? 'active' : '' }}" href="{{ route('admin.customers.index') }}">Customers</a>
                <a class="{{ request()->routeIs('admin.orders.*') ? 'active' : '' }}" href="{{ route('admin.orders.index') }}">Orders</a>
                <a class="{{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.index') }}">Settings</a>
            </nav>
            <a class="admin-store-link" href="{{ route('home') }}">← View storefront</a>
        </aside>
        <div class="admin-main">
            <header class="admin-topbar">
                <div>
                    <p class="eyebrow">Nasenyi Jewish Community</p>
                    <span>Store administration</span>
                </div>
                <div class="admin-user">
                    <span>{{ auth()->user()->name }}</span>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button class="text-action" type="submit">Sign out</button>
                    </form>
                </div>
            </header>
            <main class="admin-content">
                @if (session('success'))
                    <p class="notice notice-success" role="status">{{ session('success') }}</p>
                @endif
                @if ($errors->any())
                    <div class="notice notice-error" role="alert">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif
                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
