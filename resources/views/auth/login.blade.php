@extends('layouts.store')

@section('title', 'Sign in | Nasenyi Jewish Community')

@section('content')
<main class="page-content auth-page">
    <section class="auth-card">
        <p class="eyebrow">Welcome back</p>
        <h1>Sign in</h1>
        <p>Access your Nasenyi account and shopping activity.</p>
        @if ($errors->any())
            <div class="notice notice-error" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif
        <form class="stacked-form" action="{{ route('login.store') }}" method="POST">
            @csrf
            <label for="email">Email address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
            <label for="password">Password</label>
            <input id="password" type="password" name="password" autocomplete="current-password" required>
            <label class="checkbox-label"><input type="checkbox" name="remember" value="1"> Keep me signed in</label>
            <button class="primary-button" type="submit">Sign in</button>
        </form>
        <p class="auth-switch">New to Nasenyi? <a href="{{ route('register') }}">Create an account</a></p>
    </section>
</main>
@endsection
