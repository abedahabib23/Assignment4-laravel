<?php
/**
 * Shared helpers for the benchmark scripts. Benchmark-only code: nothing under app/, routes/,
 * config/, database/ or resources/ is touched by any script in this folder.
 */

const BENCH_ROOT = __DIR__ . '/..';

/** Deterministic synthetic dataset definition (identical for BEFORE and AFTER runs). */
const BENCH_DATASET = [
    'seed'                       => 20260101,
    'reference_time'             => '2026-12-01 12:00:00',
    'admin_users'                => 1,
    'teacher_users'              => 1,
    'customer_users'             => 30,
    'tags'                       => 12,
    'tasks_admin'                => 800,   // owned by the admin (admin dashboard reads only these)
    'tasks_teacher'              => 1000,  // owned by the teacher (tasks index, teacher scope)
    'tasks_primary_customer'     => 1000,  // owned by customer #1 (primary customer dashboard)
    'tasks_per_other_customer'   => 40,    // 29 other customers
    'notes_per_task_max'         => 3,     // uniform 0..3
    'tags_per_task_max'          => 3,     // uniform 0..3 distinct tags
    'completed_ratio_percent'    => 40,
    'assigned_to_primary'        => 60,
    'assigned_to_teacher'        => 30,
    'assigned_per_other_customer'=> 20,
    'unread_notifications_each'  => 150,   // primary customer, teacher, admin
];

/** Synthetic, local-only credential shared by every generated user (no real account). */
const BENCH_PASSWORD = 'bench-synthetic-pass-1';

function bench_accounts(): array
{
    return [
        'customer' => ['email' => 'bench.customer1@example.test', 'name' => 'Bench Customer 1', 'role' => 'customer'],
        'teacher'  => ['email' => 'bench.teacher@example.test',   'name' => 'Bench Teacher',    'role' => 'teacher'],
        'admin'    => ['email' => 'bench.admin@example.test',     'name' => 'Bench Admin',      'role' => 'admin'],
    ];
}

function bench_paths(string $work): array
{
    return [
        'work'     => $work,
        'db'       => $work . DIRECTORY_SEPARATOR . 'bench.sqlite',
        'views'    => $work . DIRECTORY_SEPARATOR . 'views',
        'metrics'  => $work . DIRECTORY_SEPARATOR . 'server-metrics.csv',
        'sqlcap'   => $work . DIRECTORY_SEPARATOR . 'sql-capture.json',
        'expected' => $work . DIRECTORY_SEPARATOR . 'expected.json',
        'cookies'  => $work . DIRECTORY_SEPARATOR . 'cookies',
        'serverlog'=> $work . DIRECTORY_SEPARATOR . 'server.log',
    ];
}

/**
 * Environment forced onto every benchmark process (server + prepare). No real secrets:
 * APP_KEY / JWT_SECRET are synthetic values derived from a constant string.
 */
function bench_env(array $paths, int $port): array
{
    return [
        'APP_NAME'            => 'BenchApp',
        'APP_ENV'             => 'local',
        'APP_DEBUG'           => 'false',
        'APP_URL'             => "http://127.0.0.1:$port",
        'APP_KEY'             => 'base64:' . base64_encode(hash('sha256', 'bench-synthetic-app-key', true)),
        'JWT_SECRET'          => hash('sha256', 'bench-synthetic-jwt'),
        'DB_CONNECTION'       => 'sqlite',
        'DB_DATABASE'         => $paths['db'],
        'DB_URL'              => '',
        'DB_FOREIGN_KEYS'     => 'true',
        'SESSION_DRIVER'      => 'cookie',
        'SESSION_ENCRYPT'     => 'false',
        'CACHE_STORE'         => 'array',
        'QUEUE_CONNECTION'    => 'sync',
        'BROADCAST_CONNECTION'=> 'null',
        'MAIL_MAILER'         => 'array',
        // NOT 'null': Laravel's env() turns the string "null" into PHP null, which makes the logger fall
        // back to the emergency logger writing into the repository's storage/logs/laravel.log.
        // 'stderr' goes to the server log file inside the work dir (outside the repository).
        'LOG_CHANNEL'         => 'stderr',
        'LOG_STACK'           => 'stderr',
        'TELESCOPE_ENABLED'   => 'false',
        'DEBUGBAR_ENABLED'    => 'false',
        'BCRYPT_ROUNDS'       => '4',
        'VIEW_COMPILED_PATH'  => $paths['views'],
        'BENCH_WORK_DIR'      => $paths['work'],
        'BENCH_DB_FILE'       => $paths['db'],
    ];
}

function bench_apply_env(array $env): void
{
    foreach ($env as $k => $v) {
        putenv("$k=$v");
        $_ENV[$k] = $v;
        $_SERVER[$k] = $v;
    }
}

function bench_norm_path(string $p): string
{
    $r = realpath($p);
    return strtolower(str_replace('\\', '/', $r !== false ? $r : $p));
}

/** Abort unless the DB the engine really opened is the disposable benchmark file. */
function bench_assert_isolated(PDO $pdo, string $expectedDb): string
{
    $row = $pdo->query('PRAGMA database_list')->fetch(PDO::FETCH_ASSOC);
    $file = $row['file'] ?? '';
    if ($file === '' || bench_norm_path($file) !== bench_norm_path($expectedDb)) {
        fwrite(STDERR, "ISOLATION FAILURE: engine file '$file' != expected benchmark DB\n");
        exit(2);
    }
    if (bench_norm_path($file) === bench_norm_path(BENCH_ROOT . '/database/database.sqlite')) {
        fwrite(STDERR, "ISOLATION FAILURE: benchmark DB resolves to the development database\n");
        exit(2);
    }
    return $file;
}

function bench_arg(array $argv, string $name, $default = null)
{
    foreach ($argv as $a) {
        if (str_starts_with($a, "--$name=")) {
            return substr($a, strlen($name) + 3);
        }
    }
    return $default;
}

/** Descriptive statistics. Percentile = nearest-rank on the sorted measured values. */
function bench_stats(array $v, int $prec = 3): array
{
    $n = count($v);
    if ($n === 0) {
        return ['n' => 0, 'average' => null, 'min' => null, 'max' => null, 'median' => null, 'p95' => null, 'stddev' => null];
    }
    sort($v);
    $avg = array_sum($v) / $n;
    $median = $n % 2 ? $v[intdiv($n, 2)] : ($v[$n / 2 - 1] + $v[$n / 2]) / 2;
    $p95 = $v[max(0, (int) ceil(0.95 * $n) - 1)];
    $var = 0.0;
    foreach ($v as $x) {
        $var += ($x - $avg) ** 2;
    }
    return [
        'n'      => $n,
        'average'=> round($avg, $prec),
        'min'    => round($v[0], $prec),
        'max'    => round($v[$n - 1], $prec),
        'median' => round($median, $prec),
        'p95'    => round($p95, $prec),
        'stddev' => round(sqrt($var / max(1, $n - 1)), $prec),
    ];
}
