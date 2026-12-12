<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    /**
     * Isolation guard: every test must run on a disposable in-memory SQLite
     * database, never on a file such as database/database.sqlite, and must not
     * reach external broadcasting or mail services.
     */
    protected function setUp(): void
    {
        parent::setUp();

        // Never broadcast to a real service from tests (phpunit.xml does not set it).
        config(['broadcasting.default' => 'null']);

        $connection = DB::connection();
        $file = $connection->getPdo()->query('PRAGMA database_list')->fetch(\PDO::FETCH_ASSOC)['file'] ?? null;

        if ($connection->getDriverName() !== 'sqlite' || ($file !== '' && $file !== null)) {
            $this->fail('Test isolation failure: the test database must be in-memory SQLite, got file "'.$file.'".');
        }

        if (config('mail.default') !== 'array') {
            $this->fail('Test isolation failure: mail driver must be "array".');
        }
    }
}
