<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * F05: foreign key columns that the application filters, joins or cascades on must be indexed.
 * SQLite does not create an index for a FOREIGN KEY automatically.
 */
class ForeignKeyIndexesTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{0: string, 1: string}> label => [query, table] */
    public static function lookups(): array
    {
        return [
            'tasks by user_id (dashboards, task list)' => ['select * from tasks where user_id = 1 and deleted_at is null', 'tasks'],
            'notes by task_id (eager load, cascade)' => ['select * from notes where task_id in (1, 2, 3)', 'notes'],
            'task_user by task_id (assignees)' => ['select * from task_user where task_id = 1', 'task_user'],
            'task_user by user_id (assignedTasks)' => ['select * from task_user where user_id = 1', 'task_user'],
            'role_user by user_id (User::roles)' => ['select * from role_user where user_id = 1', 'role_user'],
            'role_user by role_id (Role::users, cascade)' => ['select * from role_user where role_id = 1', 'role_user'],
            'permission_role by role_id (Role::permissions)' => ['select * from permission_role where role_id = 1', 'permission_role'],
            'permission_role by permission_id (Permission::roles, cascade)' => ['select * from permission_role where permission_id = 1', 'permission_role'],
            'tag_task by tag_id (Tag::tasks, tag filter, cascade)' => ['select * from tag_task where tag_id = 1', 'tag_task'],
        ];
    }

    #[DataProvider('lookups')]
    public function test_lookup_uses_an_index_instead_of_scanning_the_table(string $sql, string $table): void
    {
        $plan = collect(DB::select('EXPLAIN QUERY PLAN '.$sql))->pluck('detail')->implode(' | ');

        $this->assertStringContainsString("SEARCH $table USING", $plan, "Plan: $plan");
        $this->assertStringNotContainsString("SCAN $table", $plan, "Plan: $plan");
    }

    public function test_no_duplicate_indexes_are_declared(): void
    {
        foreach (['tasks', 'notes', 'task_user', 'role_user', 'permission_role', 'tag_task'] as $table) {
            $signatures = [];
            foreach (DB::select("PRAGMA index_list('$table')") as $index) {
                $columns = collect(DB::select("PRAGMA index_info('{$index->name}')"))->pluck('name')->implode(',');
                $this->assertNotContains($columns, $signatures, "Duplicate index on $table($columns)");
                $signatures[] = $columns;
            }
        }
    }
}
