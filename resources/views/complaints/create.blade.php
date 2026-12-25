@extends('layout')

@section('title', 'Submit Complaint | Student Complaint Portal')

@section('content')
<section class="page-header">
    <div class="container">
        <h1>Submit Complaint</h1>
        <p>Fill the form carefully. Your complaint will receive a tracking ID.</p>
    </div>
</section>

<div class="container my-5">
    <div class="lux-card p-4 p-md-5">
        <form method="POST" action="{{ route('complaints.store') }}" enctype="multipart/form-data" class="row g-4">
            @csrf
            @include('complaints._form')
            <div class="col-12 d-flex flex-wrap gap-3"><button class="btn btn-lux btn-lg"><i class="bi bi-send me-2"></i>Submit Complaint</button><a href="{{ route('home') }}" class="btn btn-outline-lux btn-lg">Cancel</a></div>
        </form>
    </div>
</div>
@endsection
