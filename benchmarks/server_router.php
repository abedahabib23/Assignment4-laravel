<?php
/**
 * Router for `php -S`. It mirrors public/index.php (same bootstrap, same handleRequest) and only
 * adds benchmark instrumentation OUTSIDE the application source:
 *
 *  - counts SQL statements reported by Laravel's QueryExecuted event (count + summed driver time),
 *  - records the real PHP peak memory of THIS server process for the request (shutdown function,
 *    so it includes the terminate phase),
 *  - refuses to serve if the configured/engine-reported SQLite file is not the benchmark DB,
 *  - optional per-request SQL capture (header X-Bench-Capture-Sql: 1) used once after measuring.
 *
 * Correlation with the client is by the X-Bench-Id request header. Metrics go to a side file and
 * never into the HTTP response, so the measured response is byte-for-byte what the app produced.
 */
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

require __DIR__ . '/lib.php';

$root = realpath(__DIR__ . '/..');
$uriPath = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

// Static files (none are requested by the benchmark, kept for parity with `php -S -t public`).
if ($uriPath !== '/' && is_file($root . '/public' . $uriPath) && !str_ends_with($uriPath, '.php')) {
    return false;
}

$memAtEntry = memory_get_usage(false);
$workDir = getenv('BENCH_WORK_DIR');
$expectedDb = getenv('BENCH_DB_FILE');
$benchId = $_SERVER['HTTP_X_BENCH_ID'] ?? '';
$capture = ($_SERVER['HTTP_X_BENCH_CAPTURE_SQL'] ?? '') === '1';
$stats = ['queries' => 0, 'ms' => 0.0, 'sql' => []];

register_shutdown_function(function () use (&$stats, $workDir, $benchId, $memAtEntry, $capture) {
    if ($benchId === '' || !$workDir) {
        return;
    }
    $line = implode(',', [
        $benchId,
        http_response_code() ?: 200,
        memory_get_peak_usage(false),
        memory_get_peak_usage(true),
        $memAtEntry,
        $stats['queries'],
        round($stats['ms'], 3),
    ]) . "\n";
    file_put_contents($workDir . DIRECTORY_SEPARATOR . 'server-metrics.csv', $line, FILE_APPEND | LOCK_EX);
    if ($capture) {
        file_put_contents(
            $workDir . DIRECTORY_SEPARATOR . 'sql-capture.json',
            json_encode(['id' => $benchId, 'queries' => $stats['sql']], JSON_UNESCAPED_SLASHES) . "\n",
            FILE_APPEND | LOCK_EX
        );
    }
});

define('LARAVEL_START', microtime(true));

require $root . '/vendor/autoload.php';

/** @var Application $app */
$app = require_once $root . '/bootstrap/app.php';

$app->booted(function (Application $app) use (&$stats, $expectedDb, $capture, $uriPath) {
    // Listener first, so connection-setup statements are counted like any other statement.
    $app['events']->listen(QueryExecuted::class, function (QueryExecuted $e) use (&$stats, $capture) {
        $stats['queries']++;
        $stats['ms'] += $e->time;
        if ($capture) {
            $stats['sql'][] = $e->sql;
        }
    });

    $cfg = $app['config'];
    $default = $cfg->get('database.default');
    $path = (string) $cfg->get("database.connections.$default.database");
    $bad = $default !== 'sqlite'
        || $cfg->get("database.connections.$default.url")
        || !$expectedDb
        || bench_norm_path($path) !== bench_norm_path($expectedDb)
        || bench_norm_path($path) === bench_norm_path(BENCH_ROOT . '/database/database.sqlite');
    if (!$bad) {
        // Raw PDO (not through Connection::run), so this check is not counted as an app query.
        $row = $app['db']->connection()->getPdo()->query('PRAGMA database_list')->fetch(PDO::FETCH_ASSOC);
        $bad = bench_norm_path($row['file'] ?? '') !== bench_norm_path($expectedDb);
    }
    if ($bad) {
        http_response_code(500);
        header('Content-Type: text/plain');
        echo 'BENCH ISOLATION FAILURE: database is not the disposable benchmark file';
        exit(1);
    }

    if ($uriPath === '/__bench/info') {
        $pdo = $app['db']->connection()->getPdo();
        $row = $pdo->query('PRAGMA database_list')->fetch(PDO::FETCH_ASSOC);
        $opc = function_exists('opcache_get_status') ? @opcache_get_status(false) : false;
        header('Content-Type: application/json');
        echo json_encode([
            'php_version' => PHP_VERSION,
            'php_sapi' => PHP_SAPI,
            'php_zts' => (bool) PHP_ZTS,
            'php_os' => PHP_OS,
            'opcache_enabled' => is_array($opc) ? (bool) ($opc['opcache_enabled'] ?? false) : false,
            'xdebug' => extension_loaded('xdebug'),
            'memory_limit' => ini_get('memory_limit'),
            'laravel_version' => $app->version(),
            'sqlite_version' => $pdo->query('select sqlite_version()')->fetchColumn(),
            'sqlite_file_reported_by_engine' => $row['file'] ?? null,
            'app_env' => $cfg->get('app.env'),
            'app_debug' => (bool) $cfg->get('app.debug'),
            'db_default' => $default,
            'cache_default' => $cfg->get('cache.default'),
            'queue_default' => $cfg->get('queue.default'),
            'session_driver' => $cfg->get('session.driver'),
            'broadcast_default' => $cfg->get('broadcasting.default'),
            'mail_default' => $cfg->get('mail.default'),
            'telescope_enabled' => (bool) $cfg->get('telescope.enabled'),
            'debugbar_enabled' => $cfg->get('debugbar.enabled'),
            'view_compiled_path_inside_repo' => str_starts_with(bench_norm_path($cfg->get('view.compiled')), bench_norm_path(BENCH_ROOT)),
        ]);
        exit(0);
    }
});

$app->handleRequest(Request::capture());
