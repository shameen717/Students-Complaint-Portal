<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ComplaintController extends Controller
{
    public function home()
    {
        $stats = [
            'total' => Complaint::count(),
            'pending' => Complaint::where('status', 'Pending')->count(),
            'progress' => Complaint::where('status', 'In Progress')->count(),
            'resolved' => Complaint::where('status', 'Resolved')->count(),
        ];

        $latest = Complaint::latest()->take(5)->get();
        return view('home', compact('stats', 'latest'));
    }

    public function index(Request $request)
    {
        $query = Complaint::query();
        $isAdmin = $this->isAdmin($request);

        if ($request->filled('search')) {
            // Visitors cannot see or search by student name and roll number, only the admin can.
            $query->where(function ($q) use ($request, $isAdmin) {
                $q->where('subject', 'like', '%' . $request->search . '%')
                  ->orWhere('category', 'like', '%' . $request->search . '%');

                if ($isAdmin) {
                    $q->orWhere('student_name', 'like', '%' . $request->search . '%')
                      ->orWhere('roll_no', 'like', '%' . $request->search . '%');
                }
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $complaints = $query->latest()->paginate(8)->withQueryString();
        return view('complaints.index', compact('complaints', 'isAdmin'));
    }

    public function create()
    {
        return view('complaints.create', ['complaint' => new Complaint]);
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request) + $this->storeAttachment($request);

        $complaint = DB::transaction(function () use ($data) {
            $complaint = Complaint::create($data + ['status' => 'Pending']);
            $complaint->updates()->create(['status' => 'Pending', 'reason' => Complaint::RECEIVED_REASON]);

            return $complaint;
        });

        $this->unlock($request, $complaint);

        return redirect()->route('complaints.show', $complaint)->with('submitted', true);
    }

    public function trackForm()
    {
        return view('complaints.track');
    }

    public function track(Request $request)
    {
        $request->validate(
            ['tracking_id' => 'required|string|max:50'],
            ['tracking_id.required' => 'Please enter your Tracking ID.']
        );

        $complaint = Complaint::findByTrackingId($request->tracking_id);

        if (! $complaint) {
            return back()->withInput()->withErrors([
                'tracking_id' => 'No complaint was found with this Tracking ID. Please check it and try again.',
            ]);
        }

        $this->unlock($request, $complaint);

        return redirect()->route('complaints.show', $complaint);
    }

    public function show(Request $request, Complaint $complaint)
    {
        if (! $this->canView($request, $complaint)) {
            return $this->askForTrackingId();
        }

        return view('complaints.show', [
            'complaint' => $complaint->load('updates'),
            'isAdmin' => $this->isAdmin($request),
            'isOwner' => $this->isUnlocked($request, $complaint),
        ]);
    }

    public function print(Request $request, Complaint $complaint)
    {
        if (! $this->canView($request, $complaint)) {
            return $this->askForTrackingId();
        }

        return view('complaints.print', ['complaint' => $complaint->load('updates')]);
    }

    public function attachment(Request $request, Complaint $complaint)
    {
        if (! $this->canView($request, $complaint)) {
            return $this->askForTrackingId();
        }

        $disk = Storage::disk('local');
        abort_unless($complaint->attachment_path && $disk->exists($complaint->attachment_path), 404);

        $headers = ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store'];

        // Pictures and PDFs open in the browser, Word files are downloaded.
        return $complaint->attachmentIsImage() || $complaint->attachmentExtension() === 'pdf'
            ? $disk->response($complaint->attachment_path, $complaint->attachment_name, $headers)
            : $disk->download($complaint->attachment_path, $complaint->attachment_name, $headers);
    }

    public function edit(Request $request, Complaint $complaint)
    {
        return $this->refuseChange($request, $complaint)
            ?? view('complaints.edit', compact('complaint'));
    }

    public function update(Request $request, Complaint $complaint)
    {
        if ($refused = $this->refuseChange($request, $complaint)) {
            return $refused;
        }

        $data = $this->validatedData($request, $complaint);
        $oldPath = $complaint->attachment_path;

        if ($request->hasFile('attachment')) {
            $data += $this->storeAttachment($request);
        } elseif ($request->boolean('remove_attachment')) {
            $data += ['attachment_path' => null, 'attachment_name' => null];
        }

        $complaint->fill($data);

        if (! $complaint->isDirty()) {
            return redirect()->route('complaints.show', $complaint)->with('success', 'No changes were made.');
        }

        $attachmentChanged = $complaint->isDirty('attachment_path');

        DB::transaction(function () use ($complaint) {
            $complaint->save();
            $complaint->updates()->create([
                'status' => $complaint->status,
                'reason' => 'Complaint details were edited by the student.',
            ]);
        });

        if ($attachmentChanged && $oldPath) {
            Storage::disk('local')->delete($oldPath);
        }

        return redirect()->route('complaints.show', $complaint)->with('success', 'Complaint updated successfully.');
    }

    public function destroy(Request $request, Complaint $complaint)
    {
        if ($refused = $this->refuseChange($request, $complaint)) {
            return $refused;
        }

        $path = $complaint->attachment_path;
        $complaint->delete();

        if ($path) {
            Storage::disk('local')->delete($path);
        }

        return redirect()->route('home')->with('success', "Complaint {$complaint->tracking_id} was deleted.");
    }

    public function updateStatus(Request $request, Complaint $complaint)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Complaint::STATUSES)],
            'reason' => 'required|string|min:5|max:1000',
        ], [
            'reason.required' => 'Please write the reason for this status.',
            'reason.min' => 'Please write a clear reason (at least 5 characters).',
        ]);

        DB::transaction(function () use ($complaint, $data) {
            $complaint->update(['status' => $data['status']]);
            $complaint->updates()->create($data);
        });

        return back()->with('success', 'Complaint status updated.');
    }

    private function validatedData(Request $request, ?Complaint $complaint = null): array
    {
        // A complaint being edited may hold an older value that is no longer in the lists.
        $departments = array_filter([...Arr::flatten(config('complaints.departments')), $complaint?->department]);
        $categories = array_filter([...config('complaints.categories'), $complaint?->category]);
        $priorities = array_filter([...config('complaints.priorities'), $complaint?->priority]);

        $data = $request->validate([
            'student_name' => 'required|string|max:100',
            'roll_no' => 'required|string|max:50',
            'email' => 'nullable|email|max:150',
            'phone' => 'nullable|string|max:30',
            'department' => ['required', Rule::in($departments)],
            'semester' => 'nullable|string|max:50',
            'category' => ['required', Rule::in($categories)],
            'category_other' => 'nullable|required_if:category,Other|string|max:150',
            'priority' => ['required', Rule::in($priorities)],
            'subject' => 'required|string|max:150',
            'description' => 'required|string|min:10',
            'attachment' => [
                'nullable', 'file',
                'mimes:'.implode(',', config('complaints.attachment_types')),
                'max:'.config('complaints.attachment_max_kb'),
            ],
        ], [
            'department.in' => 'Please select a department from the list.',
            'category_other.required_if' => 'Please write the details of the "Other" category.',
            'attachment.mimes' => 'The attachment must be a picture (JPG, PNG), PDF or Word file.',
            'attachment.max' => 'The attachment must not be larger than '.(config('complaints.attachment_max_kb') / 1024).' MB.',
            'attachment.uploaded' => 'The attachment could not be uploaded. Please try a smaller file.',
        ]);

        unset($data['attachment']);
        $data['category_other'] = $data['category'] === 'Other' ? $data['category_other'] : null;

        return $data;
    }

    private function storeAttachment(Request $request): array
    {
        if (! $request->hasFile('attachment')) {
            return [];
        }

        $file = $request->file('attachment');
        $path = $file->store('complaint-attachments', 'local');
        abort_if($path === false, 500, 'The attachment could not be saved.');

        return [
            'attachment_path' => $path,
            'attachment_name' => mb_substr($file->getClientOriginalName(), -200),
        ];
    }

    private function isAdmin(Request $request): bool
    {
        return $request->user()?->role === 'admin';
    }

    /** Remembers in this browser session that the visitor knows the tracking ID. */
    private function unlock(Request $request, Complaint $complaint): void
    {
        $ids = $request->session()->get('tracked_complaints', []);
        $request->session()->put('tracked_complaints', array_values(array_unique([...$ids, $complaint->tracking_id])));
    }

    private function isUnlocked(Request $request, Complaint $complaint): bool
    {
        return in_array($complaint->tracking_id, $request->session()->get('tracked_complaints', []), true);
    }

    private function canView(Request $request, Complaint $complaint): bool
    {
        return $this->isAdmin($request) || $this->isUnlocked($request, $complaint);
    }

    private function askForTrackingId()
    {
        return redirect()->route('complaints.track')
            ->with('notice', 'Please enter the Tracking ID to open this complaint.');
    }

    /** Only the student may edit or delete, and only until the admin starts working on it. */
    private function refuseChange(Request $request, Complaint $complaint)
    {
        if (! $this->isUnlocked($request, $complaint)) {
            return $this->askForTrackingId();
        }

        if (! $complaint->isPending()) {
            return redirect()->route('complaints.show', $complaint)
                ->with('notice', 'This complaint can no longer be edited or deleted because the administration has already acted on it.');
        }

        return null;
    }
}
