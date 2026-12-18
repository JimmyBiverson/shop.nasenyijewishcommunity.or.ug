<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1a100b">
    <meta name="description" content="{{ trim($__env->yieldContent('meta_description', 'Handcrafted Nasenyi creations, made with care in Uganda.')) }}">
    <link rel="canonical" href="{{ trim($__env->yieldContent('canonical_url', url()->current())) }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="96x96" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <meta property="og:type" content="{{ trim($__env->yieldContent('og_type', 'website')) }}">
    <meta property="og:site_name" content="Nasenyi Jewish Community">
    <meta property="og:title" content="{{ trim($__env->yieldContent('og_title', $__env->yieldContent('title', 'Nasenyi Jewish Community | Handcrafted for meaningful moments'))) }}">
    <meta property="og:description" content="{{ trim($__env->yieldContent('og_description', $__env->yieldContent('meta_description', 'Handcrafted Nasenyi creations, made with care in Uganda.'))) }}">
    <meta property="og:url" content="{{ trim($__env->yieldContent('canonical_url', url()->current())) }}">
    <meta property="og:image" content="{{ url(trim($__env->yieldContent('og_image', asset('social-preview.jpg')))) }}">
    <meta property="og:image:alt" content="{{ trim($__env->yieldContent('og_image_alt', 'Handcrafted Nasenyi kippahs made in Uganda')) }}">
    <meta property="og:image:width" content="{{ trim($__env->yieldContent('og_image_width', '1200')) }}">
    <meta property="og:image:height" content="{{ trim($__env->yieldContent('og_image_height', '630')) }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ trim($__env->yieldContent('og_title', $__env->yieldContent('title', 'Nasenyi Jewish Community | Handcrafted for meaningful moments'))) }}">
    <meta name="twitter:description" content="{{ trim($__env->yieldContent('og_description', $__env->yieldContent('meta_description', 'Handcrafted Nasenyi creations, made with care in Uganda.'))) }}">
    <meta name="twitter:image" content="{{ url(trim($__env->yieldContent('og_image', asset('social-preview.jpg')))) }}">
    <title>{{ trim($__env->yieldContent('title', 'Nasenyi Jewish Community | Handcrafted for meaningful moments')) }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body data-lenis="{{ $lenisEnabled ?? 'on' }}">
    @php($cartCount = array_sum(session('cart', [])))
    <header class="topbar @yield('header-class', 'topbar--light')" id="topbar">
        <a class="brand" href="{{ route('home') }}" aria-label="Nasenyi Jewish Community home">
            <img class="brand-logo" src="{{ asset('nasenyi-logo.png') }}" alt="">
            <span>NASENYI</span>
        </a>
        <nav class="main-nav" aria-label="Main navigation">
            <a href="{{ route('shop.index') }}">Shop</a>
            <a href="{{ route('home') }}#story">Our story</a>
            <a href="{{ route('home') }}#craft">The craft</a>
        </nav>
        <div class="header-actions">
            <form class="site-search" action="{{ route('shop.index') }}" method="GET" role="search">
                <label class="sr-only" for="site-search">Search products</label>
                <input id="site-search" name="q" type="search" value="{{ request('q') }}" placeholder="Search">
                <button class="search-submit" type="submit" aria-label="Search products">⌕</button>
            </form>
            <a class="account-link" href="{{ auth()->check() ? route('account') : route('login') }}">
                {{ auth()->check() ? 'Account' : 'Sign in' }}
            </a>
            <a class="shop-mobile" href="{{ route('shop.index') }}">Shop</a>
            @auth
                <a class="cart-button" href="{{ route('cart.index') }}" aria-label="Shopping bag, {{ $cartCount }} items">
                    Bag <span id="cart-count">{{ $cartCount }}</span>
                </a>
            @else
                <a class="cart-button" href="{{ route('register') }}">Create account</a>
            @endauth
        </div>
    </header>

    @yield('content')

    <footer class="site-footer">
        <a class="brand footer-brand" href="{{ route('home') }}" aria-label="Nasenyi Jewish Community home">
            <img class="brand-logo" src="{{ asset('nasenyi-logo.png') }}" alt="">
            <span>NASENYI</span>
        </a>
        <p>Handcrafted for meaningful moments.</p>
        <nav aria-label="Footer navigation">
            <a href="{{ route('shop.index') }}">Shop</a>
            <a href="https://nasenyijewishcommunity.or.ug/">Nasenyi Jewish Community</a>
            <a href="{{ route('admin.login') }}">Store administration</a>
        </nav>
        <p class="footer-copyright">© {{ date('Y') }} Nasenyi Jewish Community – Makor Chayim</p>
    </footer>
</body>
</html>
