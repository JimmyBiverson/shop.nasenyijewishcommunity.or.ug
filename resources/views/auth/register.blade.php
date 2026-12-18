@extends('layouts.store')

@section('title', 'Create an account | Nasenyi Jewish Community')

@section('content')
<main class="page-content auth-page">
    <section class="auth-card">
        <p class="eyebrow">Join the store</p>
        <h1>Create an account</h1>
        <p>Save your details for a simpler shopping experience.</p>
        @if ($errors->any())
            <div class="notice notice-error" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif
        <form class="stacked-form" action="{{ route('register.store') }}" method="POST">
            @csrf
            <label for="name">Full name</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" autocomplete="name" maxlength="120" required autofocus>
            <label for="email">Email address</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="email" required>
            <label for="password">Password</label>
            <input id="password" type="password" name="password" autocomplete="new-password" minlength="12" required>
            <label for="password_confirmation">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" minlength="12" required>
            <button class="primary-button" type="submit">Create account</button>
        </form>
        <p class="auth-switch">Already registered? <a href="{{ route('login') }}">Sign in</a></p>
    </section>
</main>
@endsection
