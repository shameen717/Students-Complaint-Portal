<?php
require $argv[1] . '/vendor/autoload.php';
$app = require $argv[1] . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use App\Models\{User, Complaint, ComplaintStatusLog};
if (config('database.connections.mysql.database') !== 'scp_demo') { exit("wrong database\n"); }
config(['mail.default' => 'array']);
$h = Illuminate\Support\Facades\Hash::make('password');
$mk = fn ($n, $e, $r, $d = null, $roll = null) => User::create(['name' => $n, 'email' => $e, 'role' => $r, 'department' => $d, 'roll_number' => $roll, 'password' => $h]);
$officer = $mk('Demo Officer', 'officer@example.test', 'officer');
$head = $mk('Demo Head IT', 'head@example.test', 'department_head', 'Information Technology');
$s1 = $mk('Demo Student One', 'student1@example.test', 'student', 'Information Technology', 'DEMO-001');
$s2 = $mk('Demo Student Two', 'student2@example.test', 'student', 'Physics', 'DEMO-002');
$admin = User::where('role', 'admin')->first();
$rows = [
    [$s1, 'Lab computers not starting', 'infrastructure', 'Information Technology', 'high', 'resolved', 20, 30],
    [$s1, 'Fee challan shows wrong amount', 'fees', 'Accounts and Fees', 'high', 'in_progress', 6, null],
    [$s2, 'Wi-Fi drops in physics block', 'infrastructure', 'Physics', 'medium', 'resolved', 34, 52],
    [$s2, 'Mid-term result missing', 'results', 'Examinations', 'high', 'pending', 2, null],
    [null, 'Bus arrives late every morning', 'other', 'Transport', 'medium', 'in_progress', 9, null],
    [$s1, 'Water cooler broken in hostel', 'hostel', 'Hostel', 'low', 'resolved', 45, 74],
    [$s2, 'Duplicate of fee complaint', 'fees', 'Accounts and Fees', 'low', 'rejected', 12, null],
    [null, 'Class timing clash', 'academics', 'Information Technology', 'medium', 'pending', 1, null],
];
foreach ($rows as [$u, $t, $cat, $dep, $pri, $st, $days, $hours]) {
    $at = now()->subDays($days);
    $c = new Complaint(['complaint_code' => Complaint::generateComplaintCode(), 'user_id' => $u?->id, 'is_anonymous' => $u === null,
        'title' => $t, 'category' => $cat, 'department' => $dep, 'priority' => $pri, 'status' => $st,
        'description' => 'Demonstration record for the project report: ' . $t . '.',
        'resolved_at' => $hours ? $at->copy()->addHours($hours) : null,
        'rejection_reason' => $st === 'rejected' ? 'Already reported in another complaint.' : null]);
    $c->created_at = $at; $c->save();
    $log = function ($status, $when, $by, $r) use ($c) { $l = new ComplaintStatusLog(['complaint_id' => $c->id, 'status' => $status, 'remarks' => $r, 'changed_by' => $by]); $l->created_at = $when; $l->save(); };
    $log('pending', $at, $u?->id, 'Complaint submitted.');
    if ($st !== 'pending') $log($st === 'rejected' ? 'rejected' : 'in_progress', $at->copy()->addHours(3), $officer->id, $st === 'rejected' ? null : 'Forwarded to the department.');
    if ($st === 'resolved') $log('resolved', $c->resolved_at, $officer->id, 'Fixed and checked.');
}
echo 'users ', User::count(), ' complaints ', Complaint::count(), "\n";
