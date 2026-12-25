@php($date = fn ($value) => $value->timezone(config('complaints.timezone'))->format('d M Y, h:i A'))
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complaint {{ $complaint->tracking_id }}</title>
    <style>
        @page { size: A4; margin: 16mm; }
        * { box-sizing: border-box; }
        body { font-family: "Segoe UI", Arial, sans-serif; color: #111; font-size: 14px; line-height: 1.5; max-width: 800px; margin: 0 auto; padding: 24px; }
        header { display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; border-bottom: 3px solid #006838; padding-bottom: 12px; margin-bottom: 20px; }
        h1 { font-size: 22px; margin: 0; }
        h2 { font-size: 16px; margin: 24px 0 8px; color: #006838; }
        header p { margin: 0; }
        .id { text-align: right; }
        .id strong { font-size: 18px; white-space: nowrap; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #bbb; padding: 7px 10px; text-align: left; vertical-align: top; overflow-wrap: anywhere; }
        th { background: #eef8f2; width: 22%; }
        .history th { width: auto; }
        tr, img { break-inside: avoid; }
        .description { white-space: pre-wrap; overflow-wrap: anywhere; margin: 0; }
        img { max-width: 100%; max-height: 420px; }
        footer { margin-top: 28px; border-top: 1px solid #bbb; padding-top: 10px; font-size: 12px; color: #444; }
        .actions { margin-bottom: 20px; }
        button { font: inherit; font-weight: 700; padding: 10px 20px; border: 0; border-radius: 10px; background: #006838; color: #fff; cursor: pointer; }
        @media print { .actions { display: none; } body { padding: 0; } * { print-color-adjust: exact; -webkit-print-color-adjust: exact; } }
    </style>
</head>
<body>
<div class="actions"><button type="button" onclick="window.print()">Print / Save as PDF</button></div>

<header>
    <div><h1>Student Complaint Portal</h1><p>Complaint Record</p></div>
    <div class="id"><p>Tracking ID</p><strong>{{ $complaint->tracking_id }}</strong></div>
</header>

<table>
    <tr><th>Student Name</th><td>{{ $complaint->student_name }}</td><th>Roll Number</th><td>{{ $complaint->roll_no }}</td></tr>
    <tr><th>Email</th><td>{{ $complaint->email ?? 'N/A' }}</td><th>Phone</th><td>{{ $complaint->phone ?? 'N/A' }}</td></tr>
    <tr><th>Department</th><td>{{ $complaint->department }}</td><th>Semester</th><td>{{ $complaint->semester ?? 'N/A' }}</td></tr>
    <tr><th>Category</th><td>{{ $complaint->categoryLabel() }}</td><th>Priority</th><td>{{ $complaint->priority }}</td></tr>
    <tr><th>Submitted</th><td>{{ $date($complaint->created_at) }}</td><th>Status</th><td><strong>{{ $complaint->status }}</strong></td></tr>
</table>

<h2>Subject</h2>
<p class="description">{{ $complaint->subject }}</p>

<h2>Description</h2>
<p class="description">{{ $complaint->description }}</p>

@if($complaint->attachment_path)
    <h2>Attachment</h2>
    <p>{{ $complaint->attachment_name }}</p>
    @if($complaint->attachmentIsImage())
        <img src="{{ route('complaints.attachment', $complaint) }}" alt="Attached picture">
    @endif
@endif

<h2>Status History</h2>
<table class="history">
    <thead><tr><th>Date</th><th>Status</th><th>Reason</th></tr></thead>
    <tbody>
    @foreach($complaint->updates->reverse() as $update)
        <tr><td>{{ $date($update->created_at) }}</td><td>{{ $update->status }}</td><td>{{ $update->reason }}</td></tr>
    @endforeach
    </tbody>
</table>

<footer>Printed on {{ $date(now()) }}. Use the Tracking ID on the "Track Complaint" page to see the latest status.</footer>

<script>window.addEventListener('load', function () { window.print(); });</script>
</body>
</html>
