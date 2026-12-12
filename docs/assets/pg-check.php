<?php
// php docs/assets/pg-check.php
// Runs on the PostgreSQL database configured in .env (aborts for any other driver). Synthetic rows use ids far from real
// data and everything happens inside ONE transaction that is rolled back, so the database is left unchanged.
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

foreach (['APP_RUNNING_IN_CONSOLE' => 'false', 'TELESCOPE_ENABLED' => 'false', 'DEBUGBAR_ENABLED' => 'false', 'APP_DEBUG' => 'false', 'SESSION_DRIVER' => 'array', 'BROADCAST_CONNECTION' => 'null', 'MAIL_MAILER' => 'array', 'QUEUE_CONNECTION' => 'sync', 'LOG_CHANNEL' => 'stderr'] as $k => $v) { putenv("$k=$v"); $_ENV[$k] = $v; $_SERVER[$k] = $v; }
chdir(dirname(__DIR__, 2));
require dirname(__DIR__, 2) . '/vendor/autoload.php';
$app = require dirname(__DIR__, 2) . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
config(['broadcasting.default' => 'null', 'mail.default' => 'array', 'queue.default' => 'sync', 'session.driver' => 'array']);

$app->make(Illuminate\Contracts\Debug\ExceptionHandler::class)->reportable(function (Throwable $e) {
    echo 'ORIGINAL EXCEPTION: ', get_class($e), ': ', substr($e->getMessage(), 0, 400), ' @ ', basename($e->getFile()), ':', $e->getLine(), "\n";
})->stop();
$db = DB::connection();
echo 'driver=', $db->getDriverName(), ' db=', $db->getDatabaseName(), ' version=', $db->selectOne('show server_version')->server_version, "\n";
if ($db->getDriverName() !== 'pgsql') { exit("abort: not pgsql\n"); }

$before = [];
foreach (['users', 'tasks', 'notes', 'tags', 'tag_task', 'task_user'] as $t) { $before[$t] = $db->table($t)->count(); }
echo 'row counts before: ', json_encode($before), "\n";
echo 'migrations applied: ', $db->table('migrations')->count(), "\n";
$idx = $db->select("select indexname from pg_indexes where schemaname='public' and indexname in ('tasks_user_id_index','notes_task_id_index','task_user_task_id_index','task_user_user_id_index','role_user_user_id_index','role_user_role_id_index','permission_role_role_id_index','permission_role_permission_id_index','tag_task_tag_id_index')");
echo 'F05 indexes present: ', count($idx), "/9\n";

$db->beginTransaction();
try {
    mt_srand(20260101);
    $now = '2026-12-01 12:00:00';
    $hash = password_hash('x', PASSWORD_BCRYPT, ['cost' => 4]);
    $maxUser = (int) $db->table('users')->max('id'); $maxTask = (int) $db->table('tasks')->max('id'); $maxTag = (int) $db->table('tags')->max('id');
    $u0 = $maxUser + 1000; $t0 = $maxTask + 100000; $g0 = $maxTag + 1000;   // ids far from any real row
    $users = [[$u0 + 1, 'PG Admin', 'pg.admin@example.test', 'admin'], [$u0 + 2, 'PG Teacher', 'pg.teacher@example.test', 'teacher'], [$u0 + 3, 'PG Customer', 'pg.customer@example.test', 'customer']];
    for ($i = 2; $i <= 30; $i++) { $users[] = [$u0 + 2 + $i, "PG C$i", "pg.c$i@example.test", 'customer']; }
    foreach ($users as [$id, $n, $e, $r]) { $db->table('users')->insert(['id' => $id, 'name' => $n, 'email' => $e, 'email_verified_at' => $now, 'password' => $hash, 'role' => $r, 'created_at' => $now, 'updated_at' => $now]); }
    for ($t = 1; $t <= 12; $t++) { $db->table('tags')->insert(['id' => $g0 + $t, 'name' => "pg-tag-$t", 'created_at' => $now, 'updated_at' => $now]); }
    $owners = array_merge(array_fill(0, 800, $u0 + 1), array_fill(0, 1000, $u0 + 2), array_fill(0, 1000, $u0 + 3));
    for ($c = 2; $c <= 30; $c++) { $owners = array_merge($owners, array_fill(0, 40, $u0 + 2 + $c)); }
    $tasks = $notes = $tt = [];
    $exp = [];
    foreach ($owners as $i => $o) {
        $id = $t0 + $i + 1; $done = mt_rand(1, 100) <= 40;
        $c = date('Y-m-d H:i:s', strtotime($now) - mt_rand(0, 59) * 86400);
        $tasks[] = ['id' => $id, 'title' => "PG task $id", 'description' => 'synthetic', 'is_completed' => $done, 'user_id' => $o, 'created_at' => $c, 'updated_at' => $c];
        $exp[$o]['t'] = ($exp[$o]['t'] ?? 0) + 1; $exp[$o]['c'] = ($exp[$o]['c'] ?? 0) + ($done ? 1 : 0);
        for ($n = mt_rand(0, 3); $n > 0; $n--) { $notes[] = ['task_id' => $id, 'content' => "note $n", 'created_at' => $c, 'updated_at' => $c]; }
        $pool = range(1, 12);
        for ($k = mt_rand(0, 3); $k > 0; $k--) { $p = mt_rand(0, count($pool) - 1); $tt[] = ['task_id' => $id, 'tag_id' => $g0 + $pool[$p]]; array_splice($pool, $p, 1); }
    }
    foreach (array_chunk($tasks, 500) as $ch) { $db->table('tasks')->insert($ch); }
    foreach (array_chunk($notes, 1000) as $ch) { $db->table('notes')->insert($ch); }
    foreach (array_chunk($tt, 1000) as $ch) { $db->table('tag_task')->insert($ch); }
    echo 'synthetic rows (rolled back at the end): tasks=', count($tasks), ' notes=', count($notes), ' tag_task=', count($tt), "\n";

    // ---- pages
    $pages = [['/dashboard', $u0 + 3, 'customer'], ['/admin/dashboard', $u0 + 1, 'admin'], ['/tasks', $u0 + 2, 'teacher']];
    foreach ($pages as [$path, $uid, $label]) {
        $q = 0; $db->listen(function () use (&$q) { $q++; });
        $user = App\Models\User::find($uid);
        $app['auth']->guard('web')->setUser($user);
        $req = Request::create($path, 'GET');
        $req->setLaravelSession($app['session.store']);
        $res = $app->make(Illuminate\Contracts\Http\Kernel::class)->handle($req);
        $body = $res->getContent();
        preg_match_all('/class="stats-number[^"]*">\s*(\d+)(%?)\s*</', $body, $m);
        $c = array_slice($m[1], 0, 4);
        $e = $exp[$uid]; $pending = $e['t'] - $e['c'];
        $ok = $res->getStatusCode() === 200 && (int) ($c[0] ?? -1) === $e['t'] && (int) ($c[1] ?? -1) === $e['c'];
        $pendingShown = $path === '/tasks' ? (int) ($c[2] ?? -1) : (int) ($c[2] ?? -1);
        printf("%-17s HTTP %d  counters(total,completed,pending,4th)=%s  expected total=%d completed=%d pending=%d  queries=%d  %s%s\n",
            $path, $res->getStatusCode(), json_encode(array_map('intval', $c)), $e['t'], $e['c'], $pending, $q,
            $ok && $pendingShown === $pending ? 'OK' : 'CHECK', $res->getStatusCode() !== 200 ? ' (body starts: ' . substr(strip_tags($body), 0, 120) . ')' : '');
    }

    // ---- EXPLAIN ANALYZE with and without the F05 indexes (DDL is transactional in PostgreSQL)
    $db->statement('ANALYZE tasks'); $db->statement('ANALYZE notes'); $db->statement('ANALYZE tag_task');
    $cases = [
        ['notes.task_id', 'notes_task_id_index', 'select * from notes where task_id = ' . ($t0 + 2500)],
        ['tasks.user_id', 'tasks_user_id_index', 'select * from tasks where user_id = ' . ($u0 + 10)],
        ['tag_task.tag_id', 'tag_task_tag_id_index', 'select * from tag_task where tag_id = ' . ($g0 + 5)],
    ];
    $plan = function ($sql) use ($db) {
        $rows = array_map(fn ($r) => (array) $r, $db->select('explain (analyze, costs off, timing off) ' . $sql));
        $top = array_map(fn ($r) => trim(reset($r)), $rows);
        $scan = array_values(array_filter($top, fn ($l) => preg_match('/(Seq Scan|Index Scan|Index Only Scan|Bitmap)/', $l)));
        return ($scan[0] ?? $top[0]) . '  | ' . (array_values(array_filter($top, fn ($l) => str_starts_with($l, 'Execution Time')))[0] ?? '');
    };
    foreach ($cases as [$name, $index, $sql]) {
        $with = $plan($sql);
        $db->statement('savepoint s1');
        $db->statement("drop index if exists $index");
        $without = $plan($sql);
        $db->statement('rollback to savepoint s1');   // the dropped index comes back
        echo "EXPLAIN $name\n   with index    : $with\n   without index : $without\n";
    }
} catch (Throwable $e) {
    echo 'ERROR: ', get_class($e), ': ', substr($e->getMessage(), 0, 300), "\n";
} finally {
    while ($db->transactionLevel() > 0) { $db->rollBack(); }
}
$after = [];
foreach (['users', 'tasks', 'notes', 'tags', 'tag_task', 'task_user'] as $t) { $after[$t] = $db->table($t)->count(); }
echo 'row counts after rollback: ', json_encode($after), ' (unchanged: ', var_export($after === $before, true), ")\n";
$idx = $db->select("select count(*) c from pg_indexes where schemaname='public' and indexname like '%_index' and indexname in ('tasks_user_id_index','notes_task_id_index','tag_task_tag_id_index')");
echo 'indexes still present after rollback: ', $idx[0]->c, "/3\n";
