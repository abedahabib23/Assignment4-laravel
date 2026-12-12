<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SQLite does not index FOREIGN KEY columns automatically. These indexes cover lookups the
 * application actually performs (eager loads, relation queries, dashboards) and the child-table
 * lookups needed by ON DELETE CASCADE.
 *
 * Not added on purpose: tag_task.task_id (already the leading column of the composite primary key).
 */
return new class extends Migration
{
    /** table => columns to index (one single-column index each) */
    private const INDEXES = [
        'tasks' => ['user_id'],
        'notes' => ['task_id'],
        'task_user' => ['task_id', 'user_id'],
        'role_user' => ['user_id', 'role_id'],
        'permission_role' => ['role_id', 'permission_id'],
        'tag_task' => ['tag_id'],
    ];

    public function up(): void
    {
        foreach (self::INDEXES as $table => $columns) {
            Schema::table($table, function (Blueprint $table) use ($columns) {
                foreach ($columns as $column) {
                    $table->index($column);
                }
            });
        }
    }

    public function down(): void
    {
        foreach (self::INDEXES as $table => $columns) {
            Schema::table($table, function (Blueprint $table) use ($columns) {
                foreach ($columns as $column) {
                    $table->dropIndex([$column]);
                }
            });
        }
    }
};
