@extends('layout')

@section('title', $complaint->tracking_id.' | Student Complaint Portal')

@section('content')
@php
    $statusClass = fn ($status) => strtolower(str_replace(' ', '-', $status));
    $date = fn ($value) => $value->timezone(config('complaints.timezone'))->format('d M Y, h:i A');
    $latest = $complaint->updates->first();
    $canChange = $isOwner && $complaint->isPending();
@endphp
<section class="page-header"><div class="container"><h1>Complaint Details</h1><p>Tracking ID: {{ $complaint->tracking_id }}</p></div></section>

<div class="container my-5">
    @if(session('submitted'))
        <div class="lux-card p-4 p-md-5 mb-4 text-center">
            <h4 class="fw-bold"><i class="bi bi-check-circle me-2"></i>Complaint submitted successfully</h4>
            <p class="mb-3">Your Tracking ID is:</p>
            <div class="tracking-id tracking-id-lg" id="new-tracking-id">{{ $complaint->tracking_id }}</div>
            <p class="text-muted mt-3 mb-0">Save or print this ID. You need it to track, edit or delete your complaint. Do not share it with others.</p>
        </div>
    @endif

    <div class="row g-4">
        <div class="{{ $isAdmin ? 'col-lg-8' : 'col-12' }}">
            <div class="lux-card p-4 p-md-5">
                <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                    <div><h2 class="fw-bold mb-2">{{ $complaint->subject }}</h2><span class="status-badge {{ $statusClass($complaint->status) }}">{{ $complaint->status }}</span></div>
                    <span class="tracking-id">{{ $complaint->tracking_id }}</span>
                </div>

                @if($latest)
                    <div class="status-reason {{ $statusClass($complaint->status) }} mb-4">
                        <strong>{{ $complaint->status === 'Rejected' ? 'Reason for rejection' : 'Latest update' }}</strong>
                        <p class="mb-0">{{ $latest->reason }}</p>
                    </div>
                @endif

                <div class="detail-grid">
                    <div><span>Name</span><strong>{{ $complaint->student_name }}</strong></div>
                    <div><span>Roll No</span><strong>{{ $complaint->roll_no }}</strong></div>
                    <div><span>Email</span><strong>{{ $complaint->email ?? 'N/A' }}</strong></div>
                    <div><span>Phone</span><strong>{{ $complaint->phone ?? 'N/A' }}</strong></div>
                    <div><span>Department</span><strong>{{ $complaint->department }}</strong></div>
                    <div><span>Semester</span><strong>{{ $complaint->semester ?? 'N/A' }}</strong></div>
                    <div><span>Category</span><strong>{{ $complaint->categoryLabel() }}</strong></div>
                    <div><span>Priority</span><strong>{{ $complaint->priority }}</strong></div>
                    <div><span>Submitted</span><strong>{{ $date($complaint->created_at) }}</strong></div>
                </div>
                <hr class="my-4">
                <h5 class="fw-bold">Description</h5>
                <p class="detail-text description-text">{{ $complaint->description }}</p>

                @if($complaint->attachment_path)
                    <h5 class="fw-bold mt-4">Attachment</h5>
                    <a class="lux-link" href="{{ route('complaints.attachment', $complaint) }}" target="_blank" rel="noopener">
                        @if($complaint->attachmentIsImage())
                            <img src="{{ route('complaints.attachment', $complaint) }}" alt="Attached picture" class="attachment-image d-block mb-2">
                        @endif
                        <i class="bi bi-paperclip"></i> {{ $complaint->attachment_name }}
                    </a>
                @endif

                <hr class="my-4">
                <h5 class="fw-bold mb-3">Status History</h5>
                <ul class="status-history">
                    @foreach($complaint->updates as $update)
                        <li>
                            <span class="status-badge {{ $statusClass($update->status) }}">{{ $update->status }}</span>
                            <small class="text-muted ms-2">{{ $date($update->created_at) }}</small>
                            <p class="mb-0 mt-1">{{ $update->reason }}</p>
                        </li>
                    @endforeach
                </ul>

                <div class="d-flex flex-wrap gap-3 mt-4">
                    <a href="{{ route('complaints.print', $complaint) }}" target="_blank" rel="noopener" class="btn btn-lux"><i class="bi bi-printer me-2"></i>Print</a>
                    @if($canChange)
                        <a href="{{ route('complaints.edit', $complaint) }}" class="btn btn-outline-lux"><i class="bi bi-pencil me-2"></i>Edit</a>
                        <form method="POST" action="{{ route('complaints.destroy', $complaint) }}" onsubmit="return confirm('Delete this complaint permanently? This cannot be undone.')">
                            @csrf @method('DELETE')
                            <button class="btn btn-outline-danger btn-round"><i class="bi bi-trash me-2"></i>Delete</button>
                        </form>
                    @endif
                </div>
                @if($canChange)
                    <p class="text-muted small mt-3 mb-0">You can edit or delete this complaint while it is Pending.</p>
                @endif
            </div>
        </div>
        @if($isAdmin)
        <div class="col-lg-4">
            <div class="lux-card p-4">
                <h5 class="fw-bold mb-3">Admin Status Update</h5>
                <form method="POST" action="{{ route('complaints.status', $complaint) }}">
                    @csrf @method('PATCH')
                    <label class="form-label" for="status">Status</label>
                    <select id="status" name="status" class="form-select lux-input mb-3">
                        @foreach(\App\Models\Complaint::STATUSES as $status)
                            <option value="{{ $status }}" @selected(old('status', $complaint->status) == $status)>{{ $status }}</option>
                        @endforeach
                    </select>
                    <label class="form-label" for="reason">Reason</label>
                    <textarea id="reason" name="reason" rows="4" class="form-control lux-input @error('reason') is-invalid @enderror" minlength="5" maxlength="1000" placeholder="The student will see this reason" required>{{ old('reason') }}</textarea>
                    @error('reason')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    <button class="btn btn-lux w-100 mt-3">Update Status</button>
                </form>
                <a href="{{ route('admin.dashboard.main') }}" class="btn btn-outline-lux w-100 mt-3">Back to Dashboard</a>
            </div>
        </div>
        @endif
    </div>
</div>
@endsection
