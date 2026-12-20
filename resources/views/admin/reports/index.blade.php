@extends('layouts.app')
@section('title', 'Complaint Report')

@section('content')
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
    <h3 class="mb-0"><i class="fa-solid fa-chart-column"></i> Complaint Report</h3>
    <div class="d-print-none d-flex gap-2">
        <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="fa-solid fa-print"></i> Print / Save as PDF</button>
        <a href="{{ route('admin.reports.export', request()->only('from', 'to', 'department')) }}" class="btn btn-outline-secondary"><i class="fa-solid fa-file-csv"></i> Download CSV</a>
    </div>
</div>

<div class="card card-scp p-3 mb-3 d-print-none">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label small" for="from">From</label>
            <input type="date" name="from" id="from" class="form-control form-control-sm" value="{{ request('from') }}">
        </div>
        <div class="col-md-3">
            <label class="form-label small" for="to">To</label>
            <input type="date" name="to" id="to" class="form-control form-control-sm" value="{{ request('to') }}">
        </div>
        <div class="col-md-4">
            <label class="form-label small" for="department">Department</label>
            @include('partials.department-select', ['selected' => request('department'), 'empty' => 'All', 'class' => 'form-select form-select-sm'])
        </div>
        <div class="col-md-2"><button class="btn-scp w-100" type="submit">Show</button></div>
    </form>
</div>

<p class="text-muted">
    Period: {{ request('from') ?: 'first complaint' }} to {{ request('to') ?: 'today' }}
    &nbsp;|&nbsp; Department: {{ request('department') ?: 'All' }}
    &nbsp;|&nbsp; Generated: {{ now()->format('d M Y, h:i A') }}
</p>

<div class="row g-3 mb-3">
    <div class="col-6 col-md-4">
        <div class="card card-scp p-3 h-100"><small class="text-muted">Total complaints</small><h3 class="mb-0">{{ $total }}</h3></div>
    </div>
    <div class="col-6 col-md-4">
        <div class="card card-scp p-3 h-100"><small class="text-muted">Average resolution time</small><h3 class="mb-0">{{ $avgHours === null ? '—' : $avgHours . ' hrs' }}</h3></div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card card-scp p-3 h-100"><small class="text-muted">Most complaints about</small><h3 class="mb-0 fs-5">{{ $byDepartment->except('Not specified')->keys()->first() ?? '—' }}</h3></div>
    </div>
</div>

<div class="row g-3">
    @foreach([
        'By Status' => $byStatus->mapWithKeys(fn ($n, $key) => [\App\Models\Complaint::STATUSES[$key] => $n]),
        'By Category' => $byCategory,
        'By Department' => $byDepartment,
        'By Month' => $byMonth,
    ] as $heading => $rows)
        <div class="col-md-6">
            <div class="card card-scp p-4 h-100">
                <h5>{{ $heading }}</h5>
                <table class="table table-sm mb-0">
                    <tbody>
                        @forelse($rows as $label => $count)
                            <tr>
                                <td>{{ $label }}</td>
                                <td class="text-end fw-bold">{{ $count }}</td>
                                <td class="text-end text-muted">{{ $total ? round($count / $total * 100) : 0 }}%</td>
                            </tr>
                        @empty
                            <tr><td class="text-muted">No data for this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endforeach
</div>
@endsection
