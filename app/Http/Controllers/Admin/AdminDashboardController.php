<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    // FR009 + FR015: dashboard with basic stats/reports
    public function index(Request $request)
    {
        // Department heads only see their own department's numbers
        $visible = fn () => Complaint::visibleTo($request->user());

        $totals = ['total' => $visible()->count()];
        foreach (array_keys(Complaint::STATUSES) as $status) {
            $totals[$status] = $visible()->where('status', $status)->count();
        }

        $byCategory = $visible()->select('category', DB::raw('count(*) as total'))
            ->groupBy('category')
            ->orderByDesc('total')
            ->get();

        // Average resolution time in hours, for resolved complaints
        $avgResolutionHours = $visible()->whereNotNull('resolved_at')
            ->get()
            ->avg(fn ($c) => $c->resolutionHours());

        $recentComplaints = $visible()->latest()->take(8)->get();

        return view('admin.dashboard', compact('totals', 'byCategory', 'avgResolutionHours', 'recentComplaints'));
    }
}
