<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function index(Request $request)
    {
        $complaints = Complaint::query();

        if ($request->status) {
            $complaints->where('status', $request->status);
        }

        $complaints = $complaints->latest()->get();

        $counts = Complaint::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $stats = ['Total' => $counts->sum()];
        foreach (Complaint::STATUSES as $status) {
            $stats[$status] = $counts[$status] ?? 0;
        }

        return view('admin.dashboard', compact('complaints', 'stats'));
    }
}
