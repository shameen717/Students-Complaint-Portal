@extends('layout')

@section('title', ($title ?? 'Account').' | Student Complaint Portal')

@section('content')
<section class="page-header"><div class="container"><h1>{{ $title ?? 'Account' }}</h1>@isset($subtitle)<p>{{ $subtitle }}</p>@endisset</div></section>

<div class="container my-5">
    {{ $slot }}
</div>
@endsection
