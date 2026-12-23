<?php

// CLI-only exercise against an isolated, disposable database. Run with APP_ENV=testing.
use Illuminate\Cache\DatabaseStore;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

if (PHP_SAPI !== 'cli' || getenv('APP_ENV') !== 'testing' || ! function_exists('pcntl_fork')) {
    exit(2);
}
require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$file = tempnam(sys_get_temp_dir(), 'mtc-db-');
if (! $file) {
    exit(2);
}
config(['database.connections.isolated' => [
    'driver' => 'sqlite', 'database' => $file, 'transaction_mode' => 'IMMEDIATE',
    'busy_timeout' => 10000, 'foreign_key_constraints' => true,
]]);
$db = DB::connection('isolated');
foreach (['profile_drafts', 'users'] as $table) {
    $db->statement("create table $table (id integer primary key, revision integer not null)");
    $db->table($table)->insert(['id' => 1, 'revision' => 0]);
}
$db->statement('create table cache (key text primary key, value text not null, expiration integer not null)');
(new DatabaseStore($db, 'cache'))->put('requests', 0, 600);
echo 'PHP ',PHP_VERSION,' / ',get_class($db->getPdo()),' / journal ', $db->scalar('pragma journal_mode'),PHP_EOL;
DB::purge('isolated');
unset($db);

$workers = 8;
$rounds = 30;
$start = microtime(true) + 0.3;
$children = [];
for ($i = 0; $i < $workers; $i++) {
    $pid = pcntl_fork();
    if ($pid === -1) {
        exit(2);
    }
    if ($pid > 0) {
        $children[] = $pid;

        continue;
    }
    $db = DB::connection('isolated');
    $cache = new DatabaseStore($db, 'cache');
    $db->getPdo();
    usleep(max(0, (int) (($start - microtime(true)) * 1000000)));
    $busy = 0;
    for ($j = 0; $j < $rounds; $j++) {
        try {
            $op = ($i + $j) % 3;
            if ($op === 2) {
                $cache->increment('requests');
            } else {
                $table = $op === 0 ? 'profile_drafts' : 'users';
                $db->transaction(function () use ($db, $table) {
                    $row = $db->table($table)->where('id', 1)->first();
                    usleep(2000);
                    $db->table($table)->where('id', 1)->update(['revision' => $row->revision + 1]);
                });
            }
        } catch (Throwable $e) {
            if (! str_contains($e->getMessage(), 'database is locked')) {
                fwrite(STDERR, get_class($e).' '.$e->getMessage().PHP_EOL);
                exit(100);
            }
            $busy++;
        }
    }
    exit($busy);
}
$locked = 0;
foreach ($children as $pid) {
    pcntl_waitpid($pid, $result);
    if (! pcntl_wifexited($result) || pcntl_wexitstatus($result) > $rounds) {
        exit(2);
    }
    $locked += pcntl_wexitstatus($result);
}
$db = DB::connection('isolated');
$counts = [$db->table('profile_drafts')->value('revision'), $db->table('users')->value('revision'), (new DatabaseStore($db, 'cache'))->get('requests')];
$ok = $db->scalar('pragma integrity_check') === 'ok';
echo json_encode(['workers' => $workers, 'operations' => $workers * $rounds, 'locked' => $locked, 'drafts_users_cache' => $counts, 'integrity' => $ok, 'seconds' => round(microtime(true) - $start, 2)]),PHP_EOL;
DB::purge('isolated');
unlink($file);
exit($ok && $locked === 0 && $counts === array_fill(0, 3, intdiv($workers * $rounds,3)) ? 0 : 1);
