@extends('layout')

@section('title', ($title ?? 'Account').' | Student Complaint Portal')

@section('content')
<div class="container">
    <div class="auth-wrap">
        <div class="lux-card p-4 p-md-5">
            <div class="text-center mb-4">
                <span class="brand-logo auth-logo"><i class="bi {{ $icon ?? 'bi-shield-lock' }}"></i></span>
                <h1 class="auth-title">{{ $title ?? 'Account' }}</h1>
                @isset($subtitle)<p class="text-muted mb-0">{{ $subtitle }}</p>@endisset
            </div>
            {{ $slot }}
        </div>
    </div>
</div>
@endsection
