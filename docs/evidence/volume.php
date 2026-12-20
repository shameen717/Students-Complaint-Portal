<?php
// Query and page time with 10,000 complaints. Only runs on the scp_demo database.
require $argv[1] . '/vendor/autoload.php';
$app = require $argv[1] . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
if (config('database.connections.mysql.database') !== 'scp_demo') { exit("wrong database\n"); }
$ids = DB::table('users')->where('role', 'student')->pluck('id');
$cats = ['academics', 'faculty_behavior', 'hostel', 'fees', 'results', 'harassment', 'infrastructure', 'other'];
$sts = ['pending', 'in_progress', 'resolved', 'rejected'];
$have = DB::table('complaints')->count();
for ($i = $have, $rows = []; $i < 10000; $i++) {
    $at = now()->subMinutes($i * 30);
    $rows[] = ['complaint_code' => sprintf('CMP-VOL-%06d', $i), 'user_id' => $ids[$i % count($ids)], 'title' => "Volume record $i", 'category' => $cats[$i % 8],
        'description' => str_repeat('Volume test text. ', 12), 'priority' => 'medium', 'status' => $sts[$i % 4], 'created_at' => $at, 'updated_at' => $at];
    if (count($rows) === 500) { DB::table('complaints')->insert($rows); $rows = []; }
}
if ($rows) DB::table('complaints')->insert($rows);
$queries = [
    'Newest 15' => fn () => DB::table('complaints')->latest()->limit(15)->get(),
    'Filter status + category' => fn () => DB::table('complaints')->where('status', 'pending')->where('category', 'fees')->latest()->limit(15)->get(),
    'Track by ID' => fn () => DB::table('complaints')->where('complaint_code', 'CMP-VOL-005000')->get(),
    'Search title' => fn () => DB::table('complaints')->where('title', 'like', '%record 77%')->latest()->limit(15)->get(),
];
$out = ['rows' => DB::table('complaints')->count()];
foreach ($queries as $n => $q) {
    $t = []; for ($i = 0; $i < 30; $i++) { $s = microtime(true); $q(); $t[] = (microtime(true) - $s) * 1000; }
    sort($t); $out[$n] = ['n' => 30, 'median_ms' => round(($t[14] + $t[15]) / 2, 1), 'max_ms' => round($t[29], 1)];
}
echo json_encode($out, JSON_PRETTY_PRINT), "\n";
