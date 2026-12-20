@extends('layouts.app')
@section('title', 'Reset Password')

@section('content')
<div class="auth-split-wrap">
    <div class="auth-split-card">
        <div class="auth-split-form">
            <h2>New Password</h2>
            <form method="POST" action="{{ route('password.update') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">

                <label for="email">Email</label>
                <div class="auth-input-wrap">
                    <input type="email" name="email" id="email" value="{{ old('email', $email) }}" required>
                    <i class="fa-solid fa-envelope"></i>
                </div>

                <label for="password">New Password</label>
                <div class="auth-input-wrap">
                    <input type="password" name="password" id="password" required autofocus autocomplete="new-password">
                    <i class="fa-solid fa-lock"></i>
                </div>

                <label for="password_confirmation">Confirm New Password</label>
                <div class="auth-input-wrap">
                    <input type="password" name="password_confirmation" id="password_confirmation" required autocomplete="new-password">
                    <i class="fa-solid fa-lock"></i>
                </div>

                <button class="btn-auth" type="submit">Change Password</button>
            </form>
        </div>

        <div class="auth-split-welcome">
            <h3>Almost done</h3>
            <p>Choose a new password of at least 8 characters.</p>
        </div>
    </div>
</div>
@endsection
