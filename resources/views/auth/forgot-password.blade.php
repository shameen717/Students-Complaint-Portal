@extends('layouts.app')
@section('title', 'Forgot Password')

@section('content')
<div class="auth-split-wrap">
    <div class="auth-split-card">
        <div class="auth-split-form">
            <h2>Forgot Password</h2>
            <form method="POST" action="{{ route('password.email') }}">
                @csrf
                <label for="email">Email</label>
                <div class="auth-input-wrap">
                    <input type="email" name="email" id="email" placeholder="you@example.com" value="{{ old('email') }}" required autofocus>
                    <i class="fa-solid fa-envelope"></i>
                </div>
                <button class="btn-auth" type="submit">Send Reset Link</button>
            </form>
            <p class="text-center mt-4 mb-0 auth-footer-link"><a href="{{ route('login') }}">Back to login</a></p>
        </div>

        <div class="auth-split-welcome">
            <h3>Reset your password</h3>
            <p>Enter the email you registered with and we'll send you a link to choose a new password.</p>
        </div>
    </div>
</div>
@endsection
