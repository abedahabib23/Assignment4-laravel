<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesTestData;
use Tests\TestCase;

/**
 * F01: the statistics shown on the task index (total / completed / pending / rate).
 */
class TaskStatisticsTest extends TestCase
{
    use CreatesTestData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function stats($response): array
    {
        return [
            'total' => $response->viewData('totalTasks'),
            'completed' => $response->viewData('completedTasks'),
            'pending' => $response->viewData('pendingTasks'),
            'rate' => $response->viewData('completionRate'),
        ];
    }

    public function test_mixed_completed_and_pending_tasks_are_counted_correctly(): void
    {
        $teacher = $this->makeUser('teacher');
        $this->makeTasks($teacher, 4, 6);

        $response = $this->actingAs($teacher)->get('/tasks')->assertOk();

        $this->assertSame(['total' => 10, 'completed' => 4, 'pending' => 6, 'rate' => 40.0], $this->normalise($this->stats($response)));
    }

    public function test_all_completed_tasks(): void
    {
        $teacher = $this->makeUser('teacher');
        $this->makeTasks($teacher, 5, 0);

        $stats = $this->stats($this->actingAs($teacher)->get('/tasks')->assertOk());

        $this->assertSame(['total' => 5, 'completed' => 5, 'pending' => 0, 'rate' => 100.0], $this->normalise($stats));
    }

    public function test_all_pending_tasks(): void
    {
        $teacher = $this->makeUser('teacher');
        $this->makeTasks($teacher, 0, 5);

        $stats = $this->stats($this->actingAs($teacher)->get('/tasks')->assertOk());

        $this->assertSame(['total' => 5, 'completed' => 0, 'pending' => 5, 'rate' => 0.0], $this->normalise($stats));
    }

    public function test_empty_dataset_returns_zeroes_without_division_error(): void
    {
        $teacher = $this->makeUser('teacher');

        $stats = $this->stats($this->actingAs($teacher)->get('/tasks')->assertOk());

        $this->assertSame(['total' => 0, 'completed' => 0, 'pending' => 0, 'rate' => 0.0], $this->normalise($stats));
    }

    public function test_teacher_statistics_only_include_own_tasks(): void
    {
        $teacher = $this->makeUser('teacher');
        $other = $this->makeUser('customer');
        $this->makeTasks($teacher, 1, 2);
        $this->makeTasks($other, 4, 4);

        $stats = $this->stats($this->actingAs($teacher)->get('/tasks')->assertOk());

        $this->assertSame(['total' => 3, 'completed' => 1, 'pending' => 2, 'rate' => 33.0], $this->normalise($stats));
    }

    public function test_admin_statistics_include_all_tasks(): void
    {
        $admin = $this->makeUser('admin');
        $teacher = $this->makeUser('teacher');
        $this->makeTasks($admin, 1, 1);
        $this->makeTasks($teacher, 2, 4);

        $stats = $this->stats($this->actingAs($admin)->get('/tasks')->assertOk());

        $this->assertSame(['total' => 8, 'completed' => 3, 'pending' => 5, 'rate' => 38.0], $this->normalise($stats));
    }

    public function test_statistics_ignore_list_filters_and_soft_deleted_tasks(): void
    {
        $teacher = $this->makeUser('teacher');
        $this->makeTasks($teacher, 2, 3);
        $this->makeTask($teacher, true)->delete(); // soft deleted: must not be counted

        $stats = $this->stats($this->actingAs($teacher)->get('/tasks?is_completed=1&search=zzz')->assertOk());

        $this->assertSame(['total' => 5, 'completed' => 2, 'pending' => 3, 'rate' => 40.0], $this->normalise($stats));
    }

    public function test_statistics_use_a_single_aggregate_query(): void
    {
        $teacher = $this->makeUser('teacher');
        $this->makeTasks($teacher, 3, 3);

        $queries = [];
        DB::listen(function ($q) use (&$queries) {
            $queries[] = $q->sql;
        });
        $this->actingAs($teacher)->get('/tasks')->assertOk();

        // Pagination issues one count over tasks; the statistics must add only ONE more aggregate (was three).
        $taskAggregates = array_filter($queries, fn ($sql) => str_contains($sql, 'aggregate') && str_contains($sql, '"tasks"'));
        $this->assertLessThanOrEqual(2, count($taskAggregates), implode("\n", $taskAggregates));
    }

    /** The view may expose ints or floats; compare numerically. */
    private function normalise(array $stats): array
    {
        return [
            'total' => (int) $stats['total'],
            'completed' => (int) $stats['completed'],
            'pending' => (int) $stats['pending'],
            'rate' => (float) $stats['rate'],
        ];
    }
}
