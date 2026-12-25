@extends('layout')

@section('title', 'Edit Complaint | Student Complaint Portal')

@section('content')
<section class="page-header">
    <div class="container">
        <h1>Edit Complaint</h1>
        <p>Tracking ID: {{ $complaint->tracking_id }}</p>
    </div>
</section>

<div class="container my-5">
    <div class="lux-card p-4 p-md-5">
        <form method="POST" action="{{ route('complaints.update', $complaint) }}" enctype="multipart/form-data" class="row g-4">
            @csrf @method('PUT')
            @include('complaints._form')
            <div class="col-12 d-flex flex-wrap gap-3"><button class="btn btn-lux btn-lg"><i class="bi bi-check-lg me-2"></i>Save Changes</button><a href="{{ route('complaints.show', $complaint) }}" class="btn btn-outline-lux btn-lg">Cancel</a></div>
        </form>
    </div>
</div>
@endsection
