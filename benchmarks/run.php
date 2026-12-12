<?php
/**
 * Orchestrates one benchmark run over real HTTP.
 *
 *   php benchmarks/run.php --label=before [--work=<dir>] [--port=8199] [--warmup=5] [--measured=30]
 *                          [--opcache=1] [--out=benchmarks]
 *
 * 1. builds a fresh disposable SQLite DB with deterministic synthetic data (prepare.php)
 * 2. starts `php -S` with benchmarks/server_router.php (instrumentation lives outside app code)
 * 3. verifies isolation, logs in through the real login form, runs warm-up + measured requests
 * 4. writes <label>.json and <label>-raw.csv (+ <label>-queries.json), stops ONLY the server it started
 *
 * Response time = libcurl total time of the real HTTP exchange (client side).
 * Memory / query count = measured inside the server PHP process and read back from a side file.
 */
require __DIR__ . '/lib.php';

$label    = bench_arg($argv, 'label', 'before');
$port     = (int) bench_arg($argv, 'port', 8199);
$warmup   = (int) bench_arg($argv, 'warmup', 5);
$measured = (int) bench_arg($argv, 'measured', 30);
$opcache  = (int) bench_arg($argv, 'opcache', 1);
$out      = bench_arg($argv, 'out', __DIR__);
$work     = bench_arg($argv, 'work', rtrim(sys_get_temp_dir(), '\\/') . DIRECTORY_SEPARATOR . 'laravel_tasks_bench');
$base     = "http://127.0.0.1:$port";

if (!extension_loaded('curl')) { fwrite(STDERR, "curl extension required\n"); exit(1); }
if (!is_dir($work)) { mkdir($work, 0777, true); }
$work  = realpath($work);
$paths = bench_paths($work);
$devDb = BENCH_ROOT . '/database/database.sqlite';

function sh(string $cmd): string { return trim((string) shell_exec($cmd . ' 2>&1')); }

// ------------------------------------------------------------------ STEP 1: baseline facts
$root = realpath(BENCH_ROOT);
chdir($root);
$git = [
    'commit_sha'            => sh('git rev-parse HEAD'),
    'branch'                => sh('git branch --show-current'),
    'status_short'          => sh('git status --short'),
    'tracked_changes_vs_head' => sh('git diff --name-only HEAD'),
];
$devBefore = is_file($devDb) ? ['size' => filesize($devDb), 'mtime' => filemtime($devDb)] : null;
echo "git: {$git['commit_sha']}\n";

// ------------------------------------------------------------------ STEP 2: isolated DB
echo "== prepare isolated database ==\n";
$cmd = [PHP_BINARY, __DIR__ . '/prepare.php', "--work=$work", "--port=$port"];
$p = proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $root);
$prepOut = stream_get_contents($pipes[1]);
$prepErr = stream_get_contents($pipes[2]);
$prepCode = proc_close($p);
echo $prepOut;
if ($prepCode !== 0) { fwrite(STDERR, "prepare failed ($prepCode): $prepErr\n"); exit(3); }
$expectedAll = json_decode(file_get_contents($paths['expected']), true);
file_put_contents($paths['metrics'], '');
file_put_contents($paths['sqlcap'], '');

// ------------------------------------------------------------------ server
$env = array_merge(getenv(), bench_env($paths, $port));
$args = [PHP_BINARY];
if ($opcache) { array_push($args, '-d', 'opcache.enable_cli=1', '-d', 'opcache.jit=0'); }
array_push($args, '-d', 'display_errors=0', '-S', "127.0.0.1:$port", '-t', $root . '/public', __DIR__ . '/server_router.php');
$server = proc_open($args, [0 => ['pipe', 'r'], 1 => ['file', $paths['serverlog'], 'w'], 2 => ['file', $paths['serverlog'], 'a']], $spipes, $root, $env);
if (!is_resource($server)) { fwrite(STDERR, "cannot start server\n"); exit(4); }
$serverPid = proc_get_status($server)['pid'];
$stopServer = function () use (&$server, &$serverPid) {
    if ($server && is_resource($server)) {
        if (PHP_OS_FAMILY === 'Windows') { shell_exec('taskkill /PID ' . (int) $serverPid . ' /T /F 2>&1'); }
        else { proc_terminate($server); }
        @proc_close($server);
        $server = null;
    }
};
register_shutdown_function($stopServer);

// ------------------------------------------------------------------ http helpers
$jarFiles = [];
function make_handle(string $jar)
{
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEFILE => $jar, CURLOPT_COOKIEJAR => $jar, CURLOPT_PROXY => '',
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1, CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 120,
        CURLOPT_USERAGENT => 'laravel-tasks-bench/1.0', CURLOPT_ENCODING => '',
    ]);
    return $ch;
}
function do_req($ch, string $method, string $url, array $headers = [], ?string $body = null): array
{
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);
    curl_setopt($ch, CURLOPT_POST, $method === 'POST');
    if ($method === 'POST') { curl_setopt($ch, CURLOPT_POSTFIELDS, $body ?? ''); }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $t0 = hrtime(true);
    $raw = curl_exec($ch);
    $wall = (hrtime(true) - $t0) / 1e6;
    if ($raw === false) {
        return ['error' => curl_error($ch), 'status' => 0, 'wall_ms' => $wall];
    }
    $hs = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    $head = substr($raw, 0, $hs);
    return [
        'error' => null,
        'status' => curl_getinfo($ch, CURLINFO_RESPONSE_CODE),
        'head' => $head,
        'body' => substr($raw, $hs),
        'location' => preg_match('/^Location:\s*(\S+)/mi', $head, $m) ? $m[1] : null,
        'total_ms' => curl_getinfo($ch, CURLINFO_TOTAL_TIME_T) / 1000,
        'ttfb_ms' => curl_getinfo($ch, CURLINFO_STARTTRANSFER_TIME_T) / 1000,
        'size' => curl_getinfo($ch, CURLINFO_SIZE_DOWNLOAD_T),
        'wall_ms' => $wall,
    ];
}
function fetch_metrics(string $file, string $id, int $timeoutMs = 8000): ?array
{
    static $offset = 0, $seen = [];
    $deadline = hrtime(true) + $timeoutMs * 1e6;
    do {
        clearstatcache(true, $file);
        $fh = fopen($file, 'r');
        fseek($fh, $offset);
        while (true) {
            $pos = ftell($fh);
            $line = fgets($fh);
            if ($line === false || substr($line, -1) !== "\n") { $offset = $pos; break; }
            $f = explode(',', trim($line));
            if (count($f) === 7) { $seen[$f[0]] = $f; }
            $offset = ftell($fh);
        }
        fclose($fh);
        if (isset($seen[$id])) {
            [, $status, $peak, $real, $entry, $q, $qms] = $seen[$id];
            return ['status' => (int) $status, 'peak' => (int) $peak, 'peak_real' => (int) $real, 'entry' => (int) $entry, 'queries' => (int) $q, 'query_ms' => (float) $qms];
        }
        usleep(20000);
    } while (hrtime(true) < $deadline);
    return null;
}

// wait for readiness + isolation / environment proof
$h = make_handle($paths['cookies'] . DIRECTORY_SEPARATOR . 'probe.jar');
$info = null;
for ($i = 0; $i < 100 && !$info; $i++) {
    $r = do_req($h, 'GET', "$base/__bench/info");
    if ($r['error'] === null && $r['status'] === 200) { $info = json_decode($r['body'], true); }
    else { usleep(150000); }
}
if (!$info) { fwrite(STDERR, "server did not become ready; see server log in work dir\n"); $stopServer(); exit(5); }
if (bench_norm_path($info['sqlite_file_reported_by_engine']) !== bench_norm_path($paths['db'])
    || bench_norm_path($info['sqlite_file_reported_by_engine']) === bench_norm_path($devDb)) {
    $stopServer(); fwrite(STDERR, "ISOLATION FAILURE on server side\n"); exit(2);
}
echo "ISOLATION OK (server): engine file = {$info['sqlite_file_reported_by_engine']}\n";
echo "server env: " . json_encode(array_diff_key($info, ['sqlite_file_reported_by_engine' => 1])) . "\n";

// ------------------------------------------------------------------ login (real form + CSRF)
$accounts = bench_accounts();
$handles = [];
foreach (['customer', 'admin', 'teacher'] as $k) {
    $jar = $paths['cookies'] . DIRECTORY_SEPARATOR . "$k.jar";
    @unlink($jar);
    $handles[$k] = make_handle($jar);
    $r = do_req($handles[$k], 'GET', "$base/login");
    if ($r['status'] !== 200 || !preg_match('/name="_token"\s+value="([^"]+)"/', $r['body'], $m)) {
        $stopServer(); fwrite(STDERR, "login form not available for $k (status {$r['status']})\n"); exit(6);
    }
    $post = http_build_query(['_token' => $m[1], 'email' => $accounts[$k]['email'], 'password' => BENCH_PASSWORD]);
    $r = do_req($handles[$k], 'POST', "$base/login", ['Content-Type: application/x-www-form-urlencoded'], $post);
    echo "login $k: HTTP {$r['status']} -> " . ($r['location'] ? parse_url($r['location'], PHP_URL_PATH) : 'no redirect') . "\n";
    if ($r['status'] !== 302) { $stopServer(); fwrite(STDERR, "login failed for $k\n"); exit(6); }
}

// ------------------------------------------------------------------ STEP 3: measure
$endpoints = [
    'customer_dashboard' => ['account' => 'customer', 'path' => '/dashboard',       'title' => 'Welcome back, ' . $accounts['customer']['name'], 'primary' => true],
    'admin_dashboard'    => ['account' => 'admin',    'path' => '/admin/dashboard', 'title' => 'Task Analytics'],
    'tasks_index'        => ['account' => 'teacher',  'path' => '/tasks',           'title' => 'id="tasksList"', 'cards' => 10],
];

function parse_counters(string $body): array
{
    preg_match_all('/class="stats-number[^"]*">\s*(\d+)(%?)\s*</', $body, $m);
    return array_map('intval', array_slice($m[1], 0, 4));
}
function check_response(string $key, array $ep, array $resp, array $exp): array
{
    $reasons = [];
    if ($resp['status'] !== 200) { $reasons[] = 'http_' . $resp['status']; }
    $body = $resp['body'] ?? '';
    $c = $resp['status'] === 200 ? parse_counters($body) : [];
    $cards = substr_count($body, 'class="task-card ');
    if ($resp['status'] === 200) {
        if (stripos($body, $ep['title']) === false) { $reasons[] = 'page_marker_missing'; }
        if (stripos($body, 'name="password"') !== false && stripos($body, 'name="email"') !== false) { $reasons[] = 'login_page_returned'; }
        if (count($c) < 4) { $reasons[] = 'counters_missing'; }
        else if ($key === 'customer_dashboard') {
            if ($c[0] !== $exp['total'] || $c[1] !== $exp['completed'] || $c[2] !== $exp['pending']) { $reasons[] = 'counters_mismatch'; }
        } else if ($key === 'admin_dashboard') {
            if ($c[0] !== $exp['total'] || $c[1] !== $exp['completed'] || $c[2] !== $exp['pending'] || $c[3] !== $exp['completion_rate_percent']) { $reasons[] = 'counters_mismatch'; }
        } else { // tasks_index: pending counter is the known F01 defect -> recorded, not a failure
            if ($c[0] !== $exp['total'] || $c[1] !== $exp['completed'] || $c[3] !== $exp['completion_rate_percent']) { $reasons[] = 'counters_mismatch'; }
        }
        if (isset($ep['cards']) && $cards !== $ep['cards']) { $reasons[] = "task_cards_$cards"; }
    }
    return ['reasons' => $reasons, 'counters' => $c, 'cards' => $cards];
}

$csvHead = ['run_label','endpoint','phase','seq','request_id','http_status','ok','failure_reason','response_time_ms','ttfb_ms','client_wall_ms','size_bytes','db_queries','db_query_time_ms','peak_memory_bytes','peak_memory_mb','peak_memory_real_mb','memory_at_router_entry_mb','displayed_total','displayed_completed','displayed_pending','displayed_fourth','task_cards','expected_pending'];
$rows = [];
$mb = fn (int $b) => round($b / 1048576, 6);
$shown = [];
foreach ($endpoints as $key => $ep) {
    echo "== $key: {$ep['path']} as {$ep['account']} ==\n";
    $exp = $expectedAll['expected'][$ep['account']];
    foreach (['warmup' => $warmup, 'measured' => $measured] as $phase => $n) {
        for ($seq = 1; $seq <= $n; $seq++) {
            $id = "$label-$key-$phase-" . str_pad((string) $seq, 3, '0', STR_PAD_LEFT);
            $r = do_req($handles[$ep['account']], 'GET', $base . $ep['path'], ["X-Bench-Id: $id"]);
            $reasons = []; $m = null; $chk = ['counters' => [], 'cards' => 0];
            if ($r['error'] !== null) { $reasons[] = 'curl_error'; }
            else {
                $chk = check_response($key, $ep, $r, $exp);
                $reasons = $chk['reasons'];
                $m = fetch_metrics($paths['metrics'], $id);
                if ($m === null) { $reasons[] = 'no_server_metrics'; }
            }
            $c = $chk['counters'] + [null, null, null, null];
            $rows[] = [
                $label, $key, $phase, $seq, $id, $r['status'], $reasons ? 0 : 1, implode('|', $reasons),
                isset($r['total_ms']) ? round($r['total_ms'], 3) : '', isset($r['ttfb_ms']) ? round($r['ttfb_ms'], 3) : '',
                round($r['wall_ms'], 3), $r['size'] ?? '',
                $m['queries'] ?? '', $m['query_ms'] ?? '', $m['peak'] ?? '', $m ? $mb($m['peak']) : '', $m ? $mb($m['peak_real']) : '', $m ? $mb($m['entry']) : '',
                $c[0], $c[1], $c[2], $c[3], $chk['cards'], $exp['pending'],
            ];
            if ($seq === 1 || $reasons) {
                echo "  [$phase #$seq] HTTP {$r['status']} " . ($reasons ? 'FAIL ' . implode('|', $reasons) : 'ok') . ' ' . round($r['total_ms'] ?? 0, 1) . " ms, q=" . ($m['queries'] ?? '?') . ', peak=' . ($m ? $mb($m['peak']) : '?') . " MB\n";
            }
        }
    }
    // one extra, NOT measured request that captures the SQL statements (for documentation only)
    $id = "$label-$key-sqlcapture";
    do_req($handles[$ep['account']], 'GET', $base . $ep['path'], ["X-Bench-Id: $id", 'X-Bench-Capture-Sql: 1']);
    fetch_metrics($paths['metrics'], $id);
}
$stopServer();

// ------------------------------------------------------------------ STEP 4: write results
$devAfter = is_file($devDb) ? ['size' => filesize($devDb), 'mtime' => filemtime($devDb)] : null;
$fh = fopen("$out/$label-raw.csv", 'w');
fputcsv($fh, $csvHead, ',', '"', '');
foreach ($rows as $row) { fputcsv($fh, $row, ',', '"', ''); }
fclose($fh);

$ix = array_flip($csvHead);
$col = fn (array $set, string $c) => array_map(fn ($r) => (float) $r[$ix[$c]], $set);
$summ = [];
foreach ($endpoints as $key => $ep) {
    $all = array_filter($rows, fn ($r) => $r[$ix['endpoint']] === $key);
    $meas = array_filter($all, fn ($r) => $r[$ix['phase']] === 'measured');
    $good = array_values(array_filter($meas, fn ($r) => $r[$ix['ok']] === 1));
    $bad = array_values(array_filter($all, fn ($r) => $r[$ix['ok']] !== 1));
    $codes = array_count_values(array_map(fn ($r) => (string) $r[$ix['http_status']], array_values($meas)));
    $last = end($good) ?: null;
    $summ[$key] = [
        'endpoint' => "GET {$ep['path']}",
        'authenticated_as' => $ep['account'],
        'requests' => ['warmup' => $warmup, 'measured' => $measured, 'measured_ok' => count($good), 'measured_failed' => count($meas) - count($good), 'http_status_counts_measured' => $codes],
        'database_queries' => bench_stats($col($good, 'db_queries')),
        'response_time_ms' => bench_stats($col($good, 'response_time_ms')),
        'memory_consumption_mb' => bench_stats($col($good, 'peak_memory_mb'), 4),
        'memory_consumption_real_allocated_mb' => bench_stats($col($good, 'peak_memory_real_mb'), 4),
        'db_query_time_ms_inside_server' => bench_stats($col($good, 'db_query_time_ms')),
        'functional_output' => $last ? [
            'verified_each_request' => 'status 200 + page marker + not the login page + stats counters equal the SQL ground truth' . (isset($ep['cards']) ? ' + 10 task cards' : ''),
            'displayed_counters_total_completed_pending_fourth' => [(int) $last[$ix['displayed_total']], (int) $last[$ix['displayed_completed']], (int) $last[$ix['displayed_pending']], (int) $last[$ix['displayed_fourth']]],
            'expected_total_completed_pending' => [$expectedAll['expected'][$ep['account']]['total'], $expectedAll['expected'][$ep['account']]['completed'], $expectedAll['expected'][$ep['account']]['pending']],
            'known_defect_F01_pending_counter_wrong' => $key === 'tasks_index' ? ((int) $last[$ix['displayed_pending']] !== (int) $last[$ix['expected_pending']]) : null,
        ] : null,
        'failed_requests' => array_map(fn ($r) => ['phase' => $r[$ix['phase']], 'seq' => $r[$ix['seq']], 'http_status' => $r[$ix['http_status']], 'reason' => $r[$ix['failure_reason']]], $bad),
    ];
}
$primary = $summ['customer_dashboard'];
$sqlcap = [];
foreach (file($paths['sqlcap'], FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $l) {
    $j = json_decode($l, true);
    if ($j) { $sqlcap[$j['id']] = $j['queries']; }
}
file_put_contents("$out/$label-queries.json", json_encode(['note' => 'SQL statements of ONE extra (unmeasured) request per endpoint, bindings not included', 'queries' => $sqlcap], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

$result = [
    'label' => $label,
    'captured_at_utc' => gmdate('c'),
    'primary_endpoint' => $primary['endpoint'] . ' (authenticated customer)',
    'database_queries' => $primary['database_queries'],
    'response_time_ms' => $primary['response_time_ms'],
    'memory_consumption_mb' => $primary['memory_consumption_mb'],
    'security_issues' => null,
    'security_issues_note' => 'Security audit report pending consolidation; not manually validated, therefore null (not zero).',
    'additional_endpoints' => ['admin_dashboard' => $summ['admin_dashboard'], 'tasks_index' => $summ['tasks_index']],
    'primary_endpoint_details' => $primary,
    'git' => $git,
    'environment' => [
        'os' => php_uname('s') . ' ' . php_uname('r') . ' ' . php_uname('m'),
        'cpu' => getenv('PROCESSOR_IDENTIFIER') ?: null,
        'php' => $info['php_version'] . ' (' . $info['php_sapi'] . ', ' . ($info['php_zts'] ? 'ZTS' : 'NTS') . ')',
        'laravel' => $info['laravel_version'],
        'sqlite' => $info['sqlite_version'],
        'server' => "php -S 127.0.0.1:$port (single process, one request at a time)",
        'opcache_enabled_in_server' => $info['opcache_enabled'],
        'xdebug' => $info['xdebug'],
        'memory_limit' => $info['memory_limit'],
        'app_env' => $info['app_env'], 'app_debug' => $info['app_debug'],
        'cache' => $info['cache_default'], 'queue' => $info['queue_default'], 'session' => $info['session_driver'],
        'broadcast' => $info['broadcast_default'], 'mail' => $info['mail_default'],
        'telescope_enabled' => $info['telescope_enabled'], 'debugbar_enabled' => $info['debugbar_enabled'],
        'config_route_view_cache' => 'not built (artisan optimize not run); compiled views written outside the repository',
    ],
    'dataset' => ['seed' => $expectedAll['seed'], 'row_counts' => $expectedAll['rows'], 'sqlite_file_bytes' => $expectedAll['db_bytes'], 'definition' => $expectedAll['dataset_definition'], 'expected_counters' => $expectedAll['expected']],
    'isolation' => [
        'engine_reported_file_is_benchmark_db' => true,
        'development_db_before' => $devBefore, 'development_db_after' => $devAfter,
        'development_db_unchanged' => $devBefore === $devAfter,
    ],
    'method' => [
        'warmup_requests_per_endpoint' => $warmup, 'measured_requests_per_endpoint' => $measured,
        'percentile' => 'nearest-rank on sorted measured values',
        'response_time' => 'libcurl CURLINFO_TOTAL_TIME_T of the real HTTP exchange to 127.0.0.1',
        'memory' => 'memory_get_peak_usage(false) in the server PHP process for that request (MiB = bytes/1048576); real-allocated value reported separately',
        'queries' => 'count of Illuminate QueryExecuted events in the server process for that request',
    ],
];
file_put_contents("$out/$label.json", json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");

echo "\n== SUMMARY ($label) ==\n";
foreach ($summ as $k => $s) {
    printf("%-20s ok=%d/%d  queries avg=%s  time avg=%s ms  p95=%s  mem avg=%s MB\n", $k, $s['requests']['measured_ok'], $measured,
        $s['database_queries']['average'], $s['response_time_ms']['average'], $s['response_time_ms']['p95'], $s['memory_consumption_mb']['average']);
}
echo "dev db unchanged: " . var_export($devBefore === $devAfter, true) . "\n";
echo "written: $out/$label.json, $out/$label-raw.csv, $out/$label-queries.json\n";
