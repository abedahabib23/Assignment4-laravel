<?php
/**
 * Independent re-computation of every statistic in <label>.json from <label>-raw.csv.
 * It does not reuse run.php/lib.php statistics code.
 *
 *   php benchmarks/verify.php --label=before
 *
 * Exit code 0 = every value matches (tolerance 1e-9 after rounding to the JSON precision).
 */
$label = 'before';
foreach ($argv as $a) { if (str_starts_with($a, '--label=')) { $label = substr($a, 8); } }
$dir = __DIR__;
$json = json_decode(file_get_contents("$dir/$label.json"), true);
$fh = fopen("$dir/$label-raw.csv", 'r');
$head = fgetcsv($fh, 0, ',', '"', '');
$rows = [];
while (($r = fgetcsv($fh, 0, ',', '"', '')) !== false) { $rows[] = array_combine($head, $r); }
fclose($fh);

function pct(array $s, float $p): float { sort($s); return $s[(int) ceil($p * count($s)) - 1]; }
function med(array $s): float { sort($s); $n = count($s); return $n % 2 ? $s[intdiv($n, 2)] : ($s[$n / 2 - 1] + $s[$n / 2]) / 2; }

$bad = 0; $checked = 0;
$cmp = function (string $what, $got, $want, int $prec) use (&$bad, &$checked) {
    $checked++;
    // JSON stores values rounded to $prec decimals: round the independently recomputed value the same way.
    if ($got === null || $want === null || abs(round($got, $prec) - round($want, $prec)) > 1e-9) {
        $bad++; echo "MISMATCH $what: json=" . var_export($got, true) . " recomputed=" . var_export($want, true) . "\n";
    }
};
$metrics = ['database_queries' => ['db_queries', 3], 'response_time_ms' => ['response_time_ms', 3], 'memory_consumption_mb' => ['peak_memory_mb', 4]];
$endpoints = [
    'customer_dashboard' => $json['primary_endpoint_details'],
    'admin_dashboard' => $json['additional_endpoints']['admin_dashboard'],
    'tasks_index' => $json['additional_endpoints']['tasks_index'],
];
$table = [];
foreach ($endpoints as $key => $sec) {
    $all = array_filter($rows, fn ($r) => $r['endpoint'] === $key);
    $warm = array_filter($all, fn ($r) => $r['phase'] === 'warmup');
    $meas = array_filter($all, fn ($r) => $r['phase'] === 'measured');
    $ok = array_filter($meas, fn ($r) => $r['ok'] === '1');
    $cmp("$key warmup rows", (float) count($warm), (float) $sec['requests']['warmup'], 0);
    $cmp("$key measured rows", (float) count($meas), (float) $sec['requests']['measured'], 0);
    $cmp("$key measured_ok", (float) count($ok), (float) $sec['requests']['measured_ok'], 0);
    $cmp("$key measured_failed", (float) (count($meas) - count($ok)), (float) $sec['requests']['measured_failed'], 0);
    foreach ($metrics as $jk => [$col, $prec]) {
        $v = array_map('floatval', array_column($ok, $col));
        $re = ['average' => array_sum($v) / count($v), 'min' => min($v), 'max' => max($v), 'median' => med($v), 'p95' => pct($v, 0.95)];
        foreach ($re as $stat => $val) { $cmp("$key.$jk.$stat", $sec[$jk][$stat], $val, $prec); }
        if ($key === 'customer_dashboard') { // primary top-level keys
            foreach ($re as $stat => $val) { $cmp("TOP.$jk.$stat", $json[$jk][$stat], $val, $prec); }
        }
        $table[$key][$jk] = $re;
    }
    // memory in MB must equal bytes/1048576
    foreach ($ok as $r) { $cmp("$key bytes->MB seq {$r['seq']}", (float) $r['peak_memory_mb'], round((float) $r['peak_memory_bytes'] / 1048576, 6), 6); }
    $table[$key]['codes'] = array_count_values(array_column($meas, 'http_status'));
    $table[$key]['failed'] = count($meas) - count($ok);
    $table[$key]['pending_shown'] = array_unique(array_column($ok, 'displayed_pending'));
}
$checked++; if ($json['security_issues'] !== null) { $bad++; echo "MISMATCH security_issues must be null\n"; }
$checked++; if (($json['isolation']['development_db_unchanged'] ?? false) !== true) { $bad++; echo "MISMATCH development_db_unchanged\n"; }
$head1 = trim((string) shell_exec('git -C ' . escapeshellarg(dirname($dir)) . ' rev-parse HEAD'));
$checked++; if ($json['git']['commit_sha'] !== $head1) { $bad++; echo "NOTE: commit in json differs from current HEAD\n"; }

echo "\nchecked values: $checked, mismatches: $bad\n\n";
echo "| Endpoint | Metric | Average | Min | Max | Median | P95 |\n|---|---|---|---|---|---|---|\n";
foreach ($table as $key => $t) {
    foreach (['database_queries' => 'DB queries', 'response_time_ms' => 'Response ms', 'memory_consumption_mb' => 'Peak memory MB'] as $jk => $name) {
        $p = $jk === 'memory_consumption_mb' ? 4 : 3;
        printf("| %s | %s | %s | %s | %s | %s | %s |\n", $key, $name, round($t[$jk]['average'], $p), round($t[$jk]['min'], $p), round($t[$jk]['max'], $p), round($t[$jk]['median'], $p), round($t[$jk]['p95'], $p));
    }
    echo "|  | HTTP codes / failed | " . json_encode($t['codes']) . " / {$t['failed']} | pending shown: " . implode(',', $t['pending_shown']) . " |||| \n";
}
exit($bad === 0 ? 0 : 1);
