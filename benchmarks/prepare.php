<?php
/**
 * Builds a fresh disposable SQLite database (migrations + deterministic synthetic data).
 *
 *   php benchmarks/prepare.php --work=<dir> [--port=8199]
 *
 * Safety: the environment is forced to the benchmark file BEFORE the framework boots, and the
 * engine-reported file (PRAGMA database_list) is verified before any write. The development
 * database (database/database.sqlite) is never opened.
 */
require __DIR__ . '/lib.php';

$work = bench_arg($argv, 'work');
$port = (int) bench_arg($argv, 'port', 8199);
if (!$work) {
    fwrite(STDERR, "usage: php benchmarks/prepare.php --work=<dir>\n");
    exit(1);
}
if (!is_dir($work) && !mkdir($work, 0777, true)) {
    fwrite(STDERR, "cannot create work dir\n");
    exit(1);
}
$work = realpath($work);
$paths = bench_paths($work);
@mkdir($paths['views'], 0777, true);
@mkdir($paths['cookies'], 0777, true);

// Refuse any work dir inside the repository's database/ folder or equal to the dev DB.
if (bench_norm_path($paths['db']) === bench_norm_path(BENCH_ROOT . '/database/database.sqlite')) {
    fwrite(STDERR, "refusing: work db equals development db\n");
    exit(2);
}
foreach ([$paths['db'], $paths['metrics'], $paths['sqlcap'], $paths['expected']] as $f) {
    if (file_exists($f)) {
        unlink($f);
    }
}
touch($paths['db']);

bench_apply_env(bench_env($paths, $port));

require BENCH_ROOT . '/vendor/autoload.php';
$app = require BENCH_ROOT . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$db = $app['db']->connection();
$file = bench_assert_isolated($db->getPdo(), $paths['db']);
echo "ISOLATION OK: engine file = $file\n";
$tables = $db->getPdo()->query("select count(*) from sqlite_master where type='table'")->fetchColumn();
if ((int) $tables !== 0) {
    fwrite(STDERR, "ISOLATION FAILURE: benchmark DB is not empty before migrate\n");
    exit(2);
}

$kernel->call('migrate', ['--force' => true]);
echo "migrated: " . $db->getPdo()->query("select count(*) from migrations")->fetchColumn() . " migrations\n";

// ---------------------------------------------------------------- deterministic data
$cfg = BENCH_DATASET;
mt_srand($cfg['seed']);
$ref = new DateTimeImmutable($cfg['reference_time']);
$ts = fn (DateTimeImmutable $d) => $d->format('Y-m-d H:i:s');
$hash = password_hash(BENCH_PASSWORD, PASSWORD_BCRYPT, ['cost' => 4]);
$nowS = $ts($ref);

$pdo = $db->getPdo();
$pdo->exec('PRAGMA foreign_keys = ON');
$pdo->beginTransaction();

// users: id 1 admin, id 2 teacher, ids 3..32 customers (customer #1 = id 3)
$accts = bench_accounts();
$users = [];
$users[] = [1, $accts['admin']['name'], $accts['admin']['email'], 'admin'];
$users[] = [2, $accts['teacher']['name'], $accts['teacher']['email'], 'teacher'];
$users[] = [3, $accts['customer']['name'], $accts['customer']['email'], 'customer'];
for ($i = 2; $i <= $cfg['customer_users']; $i++) {
    $users[] = [2 + $i, "Bench Customer $i", "bench.customer$i@example.test", 'customer'];
}
$ins = $pdo->prepare('insert into users (id,name,email,email_verified_at,password,role,created_at,updated_at) values (?,?,?,?,?,?,?,?)');
foreach ($users as [$id, $name, $email, $role]) {
    $ins->execute([$id, $name, $email, $nowS, $hash, $role, $nowS, $nowS]);
}
$ownerIds = ['admin' => 1, 'teacher' => 2, 'primary' => 3];

// tags
$insTag = $pdo->prepare('insert into tags (id,name,created_at,updated_at) values (?,?,?,?)');
for ($t = 1; $t <= $cfg['tags']; $t++) {
    $insTag->execute([$t, "bench-tag-$t", $nowS, $nowS]);
}

// tasks
$owners = [];
for ($i = 0; $i < $cfg['tasks_admin']; $i++) { $owners[] = 1; }
for ($i = 0; $i < $cfg['tasks_teacher']; $i++) { $owners[] = 2; }
for ($i = 0; $i < $cfg['tasks_primary_customer']; $i++) { $owners[] = 3; }
for ($c = 2; $c <= $cfg['customer_users']; $c++) {
    for ($i = 0; $i < $cfg['tasks_per_other_customer']; $i++) { $owners[] = 2 + $c; }
}
$insTask = $pdo->prepare('insert into tasks (id,title,description,is_completed,user_id,created_at,updated_at) values (?,?,?,?,?,?,?)');
$insNote = $pdo->prepare('insert into notes (task_id,content,created_at,updated_at) values (?,?,?,?)');
$insTT   = $pdo->prepare('insert into tag_task (task_id,tag_id) values (?,?)');
$taskCount = $noteCount = $ttCount = 0;
foreach ($owners as $idx => $owner) {
    $id = $idx + 1;
    $created = $ref->modify('-' . mt_rand(0, 59) . ' days -' . mt_rand(0, 23) . ' hours');
    $updated = $created->modify('+' . mt_rand(0, 72) . ' hours');
    $done = mt_rand(1, 100) <= $cfg['completed_ratio_percent'] ? 1 : 0;
    $insTask->execute([$id, "Bench task $id", "Synthetic description for task $id " . str_repeat('lorem ipsum ', mt_rand(1, 8)), $done, $owner, $ts($created), $ts($updated)]);
    $taskCount++;
    for ($n = mt_rand(0, $cfg['notes_per_task_max']); $n > 0; $n--) {
        $insNote->execute([$id, "Synthetic note $n for task $id " . str_repeat('dolor sit ', mt_rand(1, 6)), $ts($created), $ts($created)]);
        $noteCount++;
    }
    $tagIds = range(1, $cfg['tags']);
    for ($k = mt_rand(0, $cfg['tags_per_task_max']); $k > 0; $k--) {
        $pick = mt_rand(0, count($tagIds) - 1);
        $insTT->execute([$id, $tagIds[$pick]]);
        array_splice($tagIds, $pick, 1);
        $ttCount++;
    }
}

// assignments (task_user): distinct (task,user) pairs, tasks owned by someone else
$insTU = $pdo->prepare('insert into task_user (task_id,user_id,status,created_at,updated_at) values (?,?,?,?,?)');
$statuses = ['pending', 'accepted', 'rejected'];
$assign = function (int $userId, int $howMany) use (&$insTU, $statuses, $nowS, $taskCount, $owners) {
    $seen = [];
    while (count($seen) < $howMany) {
        $tid = mt_rand(1, $taskCount);
        if ($owners[$tid - 1] === $userId || isset($seen[$tid])) { continue; }
        $seen[$tid] = true;
        $insTU->execute([$tid, $userId, $statuses[mt_rand(0, 2)], $nowS, $nowS]);
    }
    return $howMany;
};
$assignCount = $assign(3, $cfg['assigned_to_primary']) + $assign(2, $cfg['assigned_to_teacher']);
for ($c = 2; $c <= $cfg['customer_users']; $c++) {
    $assignCount += $assign(2 + $c, $cfg['assigned_per_other_customer']);
}

// unread notifications
$insN = $pdo->prepare('insert into notifications (id,type,notifiable_type,notifiable_id,data,read_at,created_at,updated_at) values (?,?,?,?,?,NULL,?,?)');
$notifCount = 0;
foreach ([3, 2, 1] as $uid) {
    for ($i = 1; $i <= $cfg['unread_notifications_each']; $i++) {
        $uuid = sprintf('%08x-0000-4000-8000-%012x', $uid, $i);
        $tid = mt_rand(1, $taskCount);
        // same keys as App\Notifications\TaskAssigned::toDatabase (the views read task_id/title/message)
        $data = json_encode(['task_id' => $tid, 'title' => "Bench task $tid", 'message' => 'A new task has been assigned to you.']);
        $insN->execute([$uuid, 'App\\Notifications\\TaskAssigned', 'App\\Models\\User', $uid, $data, $nowS, $nowS]);
        $notifCount++;
    }
}
$pdo->commit();

// ---------------------------------------------------------------- expected values (straight SQL)
$count = fn (string $sql, array $p = []) => (function () use ($pdo, $sql, $p) { $s = $pdo->prepare($sql); $s->execute($p); return (int) $s->fetchColumn(); })();
$expected = [];
foreach (['customer' => 3, 'teacher' => 2, 'admin' => 1] as $key => $uid) {
    $total = $count('select count(*) from tasks where user_id=? and deleted_at is null', [$uid]);
    $done  = $count('select count(*) from tasks where user_id=? and deleted_at is null and is_completed=1', [$uid]);
    $expected[$key] = [
        'user_id'   => $uid,
        'total'     => $total,
        'completed' => $done,
        'pending'   => $total - $done,
        'completion_rate_percent' => $total ? (int) round($done / $total * 100) : 0,
    ];
}
$rows = [
    'users' => $count('select count(*) from users'),
    'tags' => $count('select count(*) from tags'),
    'tasks' => $count('select count(*) from tasks'),
    'notes' => $count('select count(*) from notes'),
    'tag_task' => $count('select count(*) from tag_task'),
    'task_user' => $count('select count(*) from task_user'),
    'notifications' => $count('select count(*) from notifications'),
];
file_put_contents($paths['expected'], json_encode([
    'seed' => $cfg['seed'],
    'rows' => $rows,
    'expected' => $expected,
    'db_bytes' => filesize($paths['db']),
    'dataset_definition' => $cfg,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

echo "rows: " . json_encode($rows) . "\n";
echo "expected: " . json_encode($expected) . "\n";
echo "READY\n";
