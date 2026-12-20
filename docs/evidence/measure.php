<?php
$base = 'http://127.0.0.1:8001'; $out = $argv[1];
$db = new PDO('mysql:host=127.0.0.1;dbname=scp_demo', 'root', '');
function h($jar, $path, $post = null, $multi = false) {
    global $base; $c = curl_init($base . $path);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => 1, CURLOPT_COOKIEFILE => sys_get_temp_dir() . "/$jar.jar", CURLOPT_COOKIEJAR => sys_get_temp_dir() . "/$jar.jar", CURLOPT_HEADER => 1]);
    if ($post) { curl_setopt($c, CURLOPT_POST, 1); curl_setopt($c, CURLOPT_POSTFIELDS, http_build_query($post)); }
    if ($multi) return $c;
    $b = curl_exec($c); $r = [curl_getinfo($c, CURLINFO_HTTP_CODE), curl_getinfo($c, CURLINFO_TOTAL_TIME) * 1000, $b]; curl_close($c); return $r;
}
function tok($jar, $p) { preg_match('/name="_token" value="([^"]+)"/', h($jar, $p)[2], $m); return $m[1] ?? ''; }
foreach (['ms', 'ma'] as $j) @unlink(sys_get_temp_dir() . "/$j.jar");
h('ms', '/login', ['_token' => tok('ms', '/login'), 'login' => 'DEMO-002', 'password' => 'password']);
h('ma', '/login', ['_token' => tok('ma', '/login'), 'login' => 'admin@iub.edu.pk', 'password' => 'Admin@123']);
$stat = function ($a) { sort($a); $n = count($a); return ['n' => $n, 'median' => round(($a[intdiv($n - 1, 2)] + $a[intdiv($n, 2)]) / 2), 'p95' => round($a[(int) ceil($n * .95) - 1]), 'max' => round(max($a)), 'raw' => array_map('round', $a)]; };
$res = [];
foreach ([['Home', 'ms', '/'], ['My Complaints', 'ms', '/complaints'], ['Admin list', 'ma', '/admin/complaints'], ['Dashboard', 'ma', '/admin/dashboard'], ['Report', 'ma', '/admin/reports']] as [$n, $j, $p]) {
    $t = []; $bad = 0; for ($i = 0; $i < 30; $i++) { $r = h($j, $p); $t[] = $r[1]; $bad += $r[0] != 200; }
    $res[$n] = $stat($t) + ['bad' => $bad];
}
$f = ['_token' => tok('ms', '/complaints/create'), 'title' => 'LOADTEST', 'category' => 'fees', 'description' => 'Load test record, removed afterwards.', 'priority' => 'low'];
$t = []; $bad = 0; for ($i = 0; $i < 30; $i++) { $r = h('ms', '/complaints', $f); $t[] = $r[1]; $bad += $r[0] != 302; }
$res['Submit complaint'] = $stat($t) + ['bad' => $bad];
$mh = curl_multi_init(); $hs = []; $t0 = microtime(true);
for ($i = 0; $i < 50; $i++) { $c = h('ms', '/complaints', $f, true); curl_setopt($c, CURLOPT_COOKIEJAR, null); $hs[] = $c; curl_multi_add_handle($mh, $c); }
do { curl_multi_exec($mh, $run); curl_multi_select($mh); } while ($run);
$ok = 0; foreach ($hs as $c) $ok += curl_getinfo($c, CURLINFO_HTTP_CODE) == 302;
$one = fn ($q) => (int) $db->query($q)->fetchColumn();
$res['parallel'] = ['sent' => 50, 'ok' => $ok, 'seconds' => round(microtime(true) - $t0, 1), 'stored_total' => $one("select count(*) from complaints where title='LOADTEST'"), 'unique_codes' => $one("select count(distinct complaint_code) from complaints where title='LOADTEST'"), 'logs' => $one("select count(*) from complaint_status_logs l join complaints c on c.id=l.complaint_id where c.title='LOADTEST'")];
$db->exec("delete from complaints where title='LOADTEST'"); $db->exec('delete from notifications');
file_put_contents($out, json_encode($res, JSON_PRETTY_PRINT));
foreach ($res as $k => $v) { unset($v['raw']); echo $k, ' ', json_encode($v), "\n"; }
