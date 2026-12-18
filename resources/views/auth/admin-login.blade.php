@extends('layouts.store')

@section('title', 'Store administration sign in | Nasenyi')
@section('header-class', 'topbar--light')

@section('content')
<main class="page-content auth-page">
    <section class="auth-card">
        <p class="eyebrow">Nasenyi store</p>
        <h1>Administration</h1>
        <p>Sign in with an authorized store administrator account.</p>
        @if ($errors->any())
            <div class="notice notice-error" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif
        <form class="stacked-form" action="{{ route('admin.login.store') }}" method="POST">
            @csrf
            <label for="email">Administrator email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required autofocus>
            <label for="password">Password</label>
            <input id="password" type="password" name="password" autocomplete="current-password" required>
            <button class="primary-button" type="submit">Sign in to admin</button>
        </form>
    </section>
</main>
@endsection
