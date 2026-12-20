@extends('layouts.app')
@section('title', 'Register')

@section('content')
<div class="auth-split-wrap">
    <div class="auth-split-card" style="min-height: 620px;">
        <div class="auth-split-form" style="flex-basis:62%; max-width:62%;">
            <h2>Create Account</h2>
            <form method="POST" action="{{ route('register') }}">
                @csrf
                <label for="name">Full Name</label>
                <div class="auth-input-wrap">
                    <input type="text" name="name" id="name" placeholder="Your full name" value="{{ old('name') }}" required autofocus>
                    <i class="fa-solid fa-user"></i>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <label for="roll_number">Roll Number</label>
                        <div class="auth-input-wrap">
                            <input type="text" name="roll_number" id="roll_number" placeholder="S23BINFT1M01016" value="{{ old('roll_number') }}" required>
                            <i class="fa-solid fa-id-card"></i>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="department">Department</label>
                        <div class="auth-input-wrap">
                            <select name="department" id="department">
                                <option value="">-- Select --</option>
                                @foreach(config('portal.academic_departments') as $d)
                                    <option value="{{ $d }}" @selected(old('department')===$d)>{{ $d }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <label for="email">Email</label>
                <div class="auth-input-wrap">
                    <input type="email" name="email" id="email" placeholder="you@example.com" value="{{ old('email') }}" required>
                    <i class="fa-solid fa-envelope"></i>
                </div>

                <div class="row">
                    <div class="col-md-6">
                        <label for="password">Password</label>
                        <div class="auth-input-wrap">
                            <input type="password" name="password" id="password" placeholder="••••••••" required>
                            <i class="fa-solid fa-lock"></i>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="password_confirmation">Confirm Password</label>
                        <div class="auth-input-wrap">
                            <input type="password" name="password_confirmation" id="password_confirmation" placeholder="••••••••" required>
                            <i class="fa-solid fa-lock"></i>
                        </div>
                    </div>
                </div>

                <button class="btn-auth mt-2" type="submit">Register</button>
            </form>

            <p class="text-center mt-4 mb-0 auth-footer-link">Already have an account? <a href="{{ route('login') }}">Login</a></p>
        </div>

        <div class="auth-split-welcome" style="width:44%;">
            <h3>Join the Portal</h3>
            <p>Create your student account to submit and track complaints — anonymously if you prefer.</p>
        </div>
    </div>
</div>
@endsection
