<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * F05: the index migration must be reversible and re-applicable (disposable in-memory database; schema changes are undone with the test transaction).
 */
class ForeignKeyIndexesMigrationTest extends TestCase
{
    use RefreshDatabase;

    private const INDEXES = [
        'tasks' => 'tasks_user_id_index',
        'notes' => 'notes_task_id_index',
        'task_user' => 'task_user_task_id_index',
        'role_user' => 'role_user_role_id_index',
        'permission_role' => 'permission_role_permission_id_index',
        'tag_task' => 'tag_task_tag_id_index',
    ];

    private function indexNames(string $table): array
    {
        return collect(DB::select("PRAGMA index_list('$table')"))->pluck('name')->all();
    }

    public function test_migration_rolls_back_and_applies_again(): void
    {
        foreach (self::INDEXES as $table => $name) {
            $this->assertContains($name, $this->indexNames($table), "$name missing after migrate");
        }

        Artisan::call('migrate:rollback', ['--step' => 1]);
        foreach (self::INDEXES as $table => $name) {
            $this->assertNotContains($name, $this->indexNames($table), "$name still present after rollback");
        }

        Artisan::call('migrate');
        foreach (self::INDEXES as $table => $name) {
            $this->assertContains($name, $this->indexNames($table), "$name missing after re-applying");
        }
    }
}
