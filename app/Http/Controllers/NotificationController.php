<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use Illuminate\Http\Request;

// FR008: in-app notifications
class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = $request->user()->notifications()->paginate(15);

        return view('notifications.index', compact('notifications'));
    }

    // Mark one notification as read and open its complaint
    public function open(Request $request, string $id)
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        $complaint = Complaint::find($notification->data['complaint_id'] ?? null);

        if (! $complaint) {
            return redirect()->route('notifications.index')->with('status', 'That complaint no longer exists.');
        }

        return redirect()->route(
            $request->user()->isStaff() ? 'admin.complaints.show' : 'complaints.show',
            $complaint
        );
    }

    public function readAll(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('status', 'All notifications marked as read.');
    }
}
