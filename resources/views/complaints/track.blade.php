@extends('layout')

@section('title', 'Track Complaint | Student Complaint Portal')

@section('content')
<section class="page-header"><div class="container"><h1>Track Complaint</h1><p>Enter your Tracking ID to see the current status of your complaint.</p></div></section>

<div class="container my-5">
    <div class="lux-card p-4 p-md-5 track-card">
        <form method="POST" action="{{ route('complaints.track.find') }}">
            @csrf
            <label class="form-label" for="tracking_id">Tracking ID</label>
            <input id="tracking_id" name="tracking_id" value="{{ old('tracking_id') }}" class="form-control form-control-lg lux-input track-input @error('tracking_id') is-invalid @enderror" placeholder="SCP-{{ date('Y') }}-XXXX-XXXX" maxlength="50" autocomplete="off" autofocus required>
            @error('tracking_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <button class="btn btn-lux btn-lg w-100 mt-4"><i class="bi bi-search me-2"></i>Track Complaint</button>
        </form>
        <p class="text-muted small mt-4 mb-0">The Tracking ID was shown when you submitted the complaint, and it is on the printed copy. If you lost it, contact the administration office.</p>
    </div>
</div>
@endsection
