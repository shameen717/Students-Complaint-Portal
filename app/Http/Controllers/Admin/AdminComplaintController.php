<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\ComplaintStatusLog;
use App\Models\User;
use App\Notifications\ComplaintNotification;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminComplaintController extends Controller
{
    // FR010 + FR013: view all complaints, filter by status/category/department/date/search
    public function index(Request $request)
    {
        $query = Complaint::visibleTo($request->user())->with('student')->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }
        if ($request->filled('department')) {
            $query->where('department', $request->department);
        }
        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }
        if ($request->filled('from')) {
            $query->whereDate('created_at', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('created_at', '<=', $request->to);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('complaint_code', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%");
            });
        }

        $complaints = $query->paginate(15)->withQueryString();

        return view('admin.complaints.index', compact('complaints'));
    }

    public function show(Request $request, Complaint $complaint)
    {
        abort_unless($complaint->isVisibleTo($request->user()), 403);

        $complaint->load('statusLogs.changedByUser', 'student', 'assignedAdmin');
        $staff = User::staff()->orderBy('name')->get();

        return view('admin.complaints.show', compact('complaint', 'staff'));
    }

    // FR011 + FR012: respond to complaint, update status, add remarks
    public function updateStatus(Request $request, Complaint $complaint)
    {
        abort_unless($complaint->isVisibleTo($request->user()), 403);

        $validated = $request->validate([
            'status' => ['required', 'in:pending,in_progress,resolved,rejected'],
            'admin_remarks' => ['nullable', 'string', 'max:2000'],
            'rejection_reason' => ['nullable', 'string', 'max:500', 'required_if:status,rejected'],
        ]);

        $complaint->status = $validated['status'];
        $complaint->admin_remarks = $validated['admin_remarks'] ?? $complaint->admin_remarks;
        $complaint->rejection_reason = $validated['status'] === 'rejected'
            ? ($validated['rejection_reason'] ?? null)
            : null;

        // Keep the first resolved time; clear it if the complaint is reopened
        $complaint->resolved_at = $validated['status'] === 'resolved' ? ($complaint->resolved_at ?? now()) : null;

        $changed = $complaint->isDirty(['status', 'admin_remarks', 'rejection_reason']);
        $complaint->save();

        ComplaintStatusLog::create([
            'complaint_id' => $complaint->id,
            'status' => $validated['status'],
            'remarks' => $validated['admin_remarks'] ?? null,
            'changed_by' => $request->user()->id,
        ]);

        // FR008: anonymous complaints have no linked student to notify
        if ($changed && $complaint->student) {
            ComplaintNotification::updated($complaint)->sendTo([$complaint->student]);
        }

        return back()->with('status', 'Complaint status updated.');
    }

    // FR014: assign complaint to a department and/or a staff member
    public function assign(Request $request, Complaint $complaint)
    {
        $validated = $request->validate([
            'department' => ['nullable', 'required_without:assigned_to', Rule::in(Complaint::departments())],
            'assigned_to' => ['nullable', Rule::in(User::staff()->pluck('id'))],
        ]);

        $previous = $complaint->assigned_to;
        $complaint->update([
            'department' => $validated['department'] ?? null,
            'assigned_to' => $validated['assigned_to'] ?? null,
        ]);

        if ($complaint->assigned_to && $complaint->assigned_to != $previous && $complaint->assigned_to != $request->user()->id) {
            ComplaintNotification::assigned($complaint)->sendTo([User::find($complaint->assigned_to)]);
        }

        return back()->with('status', 'Complaint assigned.');
    }

    // FR014: delete an invalid/spam complaint
    public function destroy(Complaint $complaint)
    {
        $complaint->delete();

        return redirect()->route('admin.complaints.index')->with('status', 'Complaint deleted.');
    }
}
