<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use PDOException;
use RuntimeException;
use Tests\TestCase;

class SQLiteTest extends TestCase
{
    public function test_production_database_reporting_omits_query_and_bindings(): void
    {
        $this->app['env'] = 'production';
        Log::spy();
        $cause = new PDOException('private message');
        $cause->errorInfo = ['HY000', 5, 'database is locked'];
        report(new QueryException('sqlite', 'select ?', ['private value'], $cause));
        Log::shouldHaveReceived('error')->once()->withArgs(function ($message, $context) {
            return $message === 'SQLite database is locked' && $context['driver_code'] === 5
                && ! str_contains(json_encode($context), 'private') && ! str_contains(json_encode($context), 'select');
        });
        Log::shouldHaveReceived('error')->once();
    }

    public function test_writer_is_reserved_before_read_and_released_on_rollback(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'mtc-sqlite-');
        try {
            foreach (['first', 'second'] as $name) {
                config(["database.connections.$name" => ['driver' => 'sqlite', 'database' => $path, 'busy_timeout' => 40, 'transaction_mode' => 'IMMEDIATE']]);
            }
            $a = DB::connection('first');
            $b = DB::connection('second');
            $a->statement('create table counters (v integer)');
            $a->table('counters')->insert(['v' => 0]);
            $a->beginTransaction();
            $this->assertSame(0, $b->table('counters')->value('v'));
            $ran = false;
            try {
                $b->transaction(function () use (&$ran) {
                    $ran = true;
                });
                $this->fail('The second writer should wait before entering the callback');
            } catch (PDOException $e) {
                $this->assertSame(5, $e->errorInfo[1]);
            }
            $this->assertFalse($ran);
            $this->assertFalse($b->getPdo()->inTransaction());
            $a->rollBack();
            $b->transaction(function () use ($b) {
                $b->table('counters')->increment('v');
                try {
                    $b->transaction(function () use ($b) {
                        $b->table('counters')->increment('v');
                        throw new RuntimeException('undo savepoint');
                    });
                } catch (RuntimeException $e) {
                    $this->assertSame('undo savepoint', $e->getMessage());
                }
                $this->assertTrue($b->getPdo()->inTransaction());
            });
            $this->assertFalse($b->getPdo()->inTransaction());
            $this->assertSame(1, $a->table('counters')->value('v'));
        } finally {
            DB::purge('first');
            DB::purge('second');
            unlink($path);
        }
    }
}
