@extends('layout')

@section('title', 'Admin Dashboard | Student Complaint Portal')

@section('content')
<section class="page-header"><div class="container"><h1>Admin Dashboard</h1><p>Review complaints and keep students updated on their status.</p></div></section>

<div class="container my-5">
    <div class="row row-cols-2 row-cols-md-3 row-cols-lg-5 g-3 mb-4">
        @foreach($stats as $label => $count)
            @php($value = $label === 'Total' ? null : $label)
            <div class="col">
                <a href="{{ route('admin.dashboard.main', array_filter(['status' => $value])) }}"
                   class="stat-box stat-link {{ request('status') == $value ? 'active' : '' }}">
                    <h3>{{ $count }}</h3><p>{{ $label }}</p>
                </a>
            </div>
        @endforeach
    </div>

    <div class="lux-card p-4 mb-4">
        <form method="GET" class="row g-3">
            <div class="col-md-10">
                <select name="status" class="form-select lux-input" aria-label="Status">
                    <option value="">All Status</option>
                    @foreach(['Pending','In Progress','Resolved','Rejected'] as $status)
                        <option value="{{ $status }}" @selected(request('status') == $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2"><button class="btn btn-lux w-100">Filter</button></div>
        </form>
    </div>

    <div class="lux-card p-0 overflow-hidden">
        <div class="d-md-none px-4 py-2">
            @forelse($complaints as $complaint)
                <div class="latest-item">
                    <div>
                        <strong>{{ $complaint->subject }}</strong><br><small class="text-nowrap">{{ $complaint->tracking_id }}</small>
                        <p class="mb-2">{{ $complaint->student_name }} ({{ $complaint->roll_no }})<br>{{ $complaint->categoryLabel() }} • {{ $complaint->priority }}</p>
                        <span class="status-badge {{ strtolower(str_replace(' ', '-', $complaint->status)) }}">{{ $complaint->status }}</span>
                    </div>
                    <a href="{{ route('complaints.show', $complaint) }}" class="btn btn-sm btn-lux">Manage</a>
                </div>
            @empty
                <p class="text-center py-4 text-muted m-0">No complaints found.</p>
            @endforelse
        </div>
        <div class="table-responsive d-none d-md-block">
            <table class="table table-lux mb-0 align-middle">
                <thead><tr><th>Tracking ID</th><th>Student</th><th>Category</th><th>Priority</th><th>Complaint</th><th>Status</th><th>Action</th></tr></thead>
                <tbody>
                @forelse($complaints as $complaint)
                    <tr>
                        <td class="text-nowrap"><small>{{ $complaint->tracking_id }}</small></td>
                        <td class="text-nowrap"><strong>{{ $complaint->student_name }}</strong><br><small>{{ $complaint->roll_no }}</small></td>
                        <td>{{ $complaint->categoryLabel() }}</td>
                        <td><span class="priority-badge">{{ $complaint->priority }}</span></td>
                        <td class="complaint-cell"><strong>{{ $complaint->subject }}</strong><br><small>{{ Str::limit($complaint->description, 90) }}</small></td>
                        <td><span class="status-badge text-nowrap {{ strtolower(str_replace(' ', '-', $complaint->status)) }}">{{ $complaint->status }}</span></td>
                        <td><a href="{{ route('complaints.show', $complaint) }}" class="btn btn-sm btn-lux">Manage</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-5 text-muted">No complaints found.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
