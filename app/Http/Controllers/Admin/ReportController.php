<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

// FR015: reports for analysis and decision-making (print or download as CSV)
class ReportController extends Controller
{
    public function index(Request $request)
    {
        $complaints = $this->query($request)->get();
        $resolved = $complaints->where('status', 'resolved')->whereNotNull('resolved_at');

        return view('admin.reports.index', [
            'total' => $complaints->count(),
            'byStatus' => collect(Complaint::STATUSES)->map(fn ($label, $key) => $complaints->where('status', $key)->count()),
            'byCategory' => $complaints->countBy(fn ($c) => $c->categoryLabel())->sortDesc(),
            'byDepartment' => $complaints->countBy(fn ($c) => $c->department ?? 'Not specified')->sortDesc(),
            'byMonth' => $complaints->countBy(fn ($c) => $c->created_at->format('M Y')),
            'avgHours' => $resolved->isEmpty() ? null : round($resolved->avg(fn ($c) => $c->resolutionHours()), 1),
        ]);
    }

    public function export(Request $request)
    {
        $complaints = $this->query($request)->with('student')->get();

        return response()->streamDownload(function () use ($complaints) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // lets Excel read the file as UTF-8
            fputcsv($out, ['Tracking ID', 'Title', 'Category', 'Department', 'Priority', 'Status', 'Submitted by', 'Submitted', 'Resolved', 'Hours to resolve']);

            foreach ($complaints as $c) {
                fputcsv($out, array_map([$this, 'safeCell'], [
                    $c->complaint_code,
                    $c->title,
                    $c->categoryLabel(),
                    $c->department ?? '',
                    ucfirst($c->priority),
                    $c->statusLabel(),
                    $c->is_anonymous ? 'Anonymous' : ($c->student->name ?? 'Unknown'),
                    $c->created_at->format('Y-m-d H:i'),
                    $c->resolved_at?->format('Y-m-d H:i') ?? '',
                    $c->resolved_at ? round($c->resolutionHours(), 1) : '',
                ]));
            }

            fclose($out);
        }, 'complaints-report-' . now()->format('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function query(Request $request)
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'department' => ['nullable', Rule::in(Complaint::departments())],
        ]);

        return Complaint::visibleTo($request->user())
            ->when($request->from, fn ($q, $from) => $q->whereDate('created_at', '>=', $from))
            ->when($request->to, fn ($q, $to) => $q->whereDate('created_at', '<=', $to))
            ->when($request->department, fn ($q, $department) => $q->where('department', $department))
            ->orderBy('created_at');
    }

    // Stop text typed by a student from running as a formula in Excel
    private function safeCell($value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }
}
