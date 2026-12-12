<?php

namespace Tests\Feature;

use App\Models\Tag;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTestData;
use Tests\TestCase;

/**
 * F06: admin dashboard statistics. The expected values below were derived by hand from the
 * synthetic dataset (and match the output of the original in-memory implementation); they pin the
 * existing meaning of every statistic while the computation moves into SQL.
 *
 * Existing quirks that are intentionally preserved (they are not part of F06):
 *  - the tasks table has no due_date/priority columns, so overdue and priority breakdowns are 0
 *    and every task falls in the "medium" bucket of completionByPriority;
 *  - "average completion time" is Carbon::diffInDays(created) from updated_at, i.e. it is
 *    negative (created is before updated) and fractional before the final round().
 */
class AdminDashboardTest extends TestCase
{
    use CreatesTestData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Carbon::setTestNow('2026-06-15 10:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function dated(User $owner, bool $completed, string $created, ?string $updated = null): Task
    {
        $task = $this->makeTask($owner, $completed);
        Task::withoutTimestamps(fn () => $task->forceFill([
            'created_at' => Carbon::parse($created),
            'updated_at' => Carbon::parse($updated ?? $created),
        ])->save());

        return $task;
    }

    /** The reference dataset described in the class docblock. Returns the admin. */
    private function referenceDataset(): User
    {
        $admin = $this->makeUser('admin');
        $a = $this->dated($admin, true, '2026-06-10 08:00:00', '2026-06-12 20:00:00'); // 2.5 days
        $b = $this->dated($admin, true, '2026-06-15 01:00:00', '2026-06-15 09:00:00'); // completed today
        $c = $this->dated($admin, false, '2026-06-15 02:00:00');
        $d = $this->dated($admin, false, '2026-04-01 12:00:00');                       // outside the 30 day window
        $e = $this->dated($admin, true, '2026-06-14 23:30:00', '2026-06-15 00:30:00'); // completed today

        $t1 = $this->makeTag('t1');
        $t2 = $this->makeTag('t2');
        $t3 = $this->makeTag('t3');
        $t4 = $this->makeTag('t4');
        $a->tags()->attach([$t1->id, $t2->id]);
        $b->tags()->attach([$t1->id]);
        $c->tags()->attach([$t2->id]);
        $d->tags()->attach([$t3->id]);
        $e->tags()->attach([$t1->id, $t4->id]);

        // Must never be counted: another user's tasks and a soft-deleted task.
        $other = $this->makeUser('customer');
        $this->dated($other, true, '2026-06-15 03:00:00');
        $this->dated($admin, true, '2026-06-15 04:00:00')->delete();

        return $admin;
    }

    public function test_statistics_for_the_reference_dataset(): void
    {
        $admin = $this->referenceDataset();

        $response = $this->actingAs($admin)->get('/admin/dashboard')->assertOk();

        $this->assertSame(5, (int) $response->viewData('totalTasks'));
        $this->assertSame(3, (int) $response->viewData('completedTasks'));
        $this->assertSame(2, (int) $response->viewData('pendingTasks'));
        $this->assertEquals(60, $response->viewData('completionRate'));
        $this->assertSame(2, (int) $response->viewData('todayCompleted'));
        $this->assertSame(0, (int) $response->viewData('overdueTasks'));
        $this->assertEquals(-1, $response->viewData('avgCompletionTime')); // mean(-2.5, -0.333, -0.0417) = -0.958
        $this->assertEquals(['completed' => 3, 'pending' => 2], $response->viewData('statusData'));
        $this->assertEquals(['low' => 0, 'medium' => 0, 'high' => 0], $response->viewData('priorityData'));
        $this->assertEquals(['low' => 0, 'medium' => 60, 'high' => 0], $response->viewData('completionByPriority'));
    }

    public function test_timeline_has_30_points_with_correct_dates_and_counts(): void
    {
        $admin = $this->referenceDataset();

        $timeline = $this->actingAs($admin)->get('/admin/dashboard')->assertOk()->viewData('timelineData');

        $this->assertCount(30, $timeline);
        $this->assertSame('May 17', $timeline[0]['date']);
        $this->assertSame('Jun 15', $timeline[29]['date']);
        $counts = array_column($timeline, 'count', 'date');
        $this->assertSame(1, $counts['Jun 10']);
        $this->assertSame(1, $counts['Jun 14']);
        $this->assertSame(2, $counts['Jun 15']);
        $this->assertSame(4, array_sum($counts), 'The April task is outside the window; other users and deleted tasks are excluded');
    }

    public function test_top_tags_are_ordered_by_usage_then_first_use(): void
    {
        $admin = $this->referenceDataset();

        $topTags = $this->actingAs($admin)->get('/admin/dashboard')->assertOk()->viewData('topTags');

        $this->assertSame(['t1' => 3, 't2' => 2, 't3' => 1, 't4' => 1], $topTags);
    }

    public function test_only_ten_top_tags_are_returned(): void
    {
        $admin = $this->makeUser('admin');
        $task = $this->dated($admin, false, '2026-06-15 01:00:00');
        for ($i = 1; $i <= 12; $i++) {
            $task->tags()->attach($this->makeTag("tag-$i")->id);
        }

        $topTags = $this->actingAs($admin)->get('/admin/dashboard')->assertOk()->viewData('topTags');

        $this->assertCount(10, $topTags);
    }

    public function test_average_completion_time_rounds_half_away_from_zero(): void
    {
        $admin = $this->makeUser('admin');
        $this->dated($admin, true, '2026-06-10 08:00:00', '2026-06-12 20:00:00'); // exactly 2.5 days

        $avg = $this->actingAs($admin)->get('/admin/dashboard')->assertOk()->viewData('avgCompletionTime');

        $this->assertEquals(-3, $avg);
    }

    public function test_empty_dataset(): void
    {
        $admin = $this->makeUser('admin');

        $response = $this->actingAs($admin)->get('/admin/dashboard')->assertOk();

        $this->assertSame(0, (int) $response->viewData('totalTasks'));
        $this->assertSame(0, (int) $response->viewData('completedTasks'));
        $this->assertSame(0, (int) $response->viewData('pendingTasks'));
        $this->assertEquals(0, $response->viewData('completionRate'));
        $this->assertSame(0, (int) $response->viewData('todayCompleted'));
        $this->assertEquals(0, $response->viewData('avgCompletionTime'));
        $this->assertEquals(['low' => 0, 'medium' => 0, 'high' => 0], $response->viewData('completionByPriority'));
        $this->assertSame([], $response->viewData('topTags'));
        $this->assertCount(30, $response->viewData('timelineData'));
        $this->assertSame(0, array_sum(array_column($response->viewData('timelineData'), 'count')));
    }

    public function test_non_admin_users_are_still_forbidden(): void
    {
        $this->actingAs($this->makeUser('customer'))->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($this->makeUser('teacher'))->get('/admin/dashboard')->assertForbidden();
    }

    public function test_no_task_models_are_hydrated_and_queries_do_not_grow_with_rows(): void
    {
        $admin = $this->makeUser('admin');
        $tag = $this->makeTag('bulk');
        $hydrated = ['task' => 0, 'tag' => 0];
        Task::retrieved(function () use (&$hydrated) { $hydrated['task']++; });
        Tag::retrieved(function () use (&$hydrated) { $hydrated['tag']++; });

        for ($i = 0; $i < 5; $i++) {
            $this->dated($admin, $i % 2 === 0, '2026-06-1'.$i.' 08:00:00')->tags()->attach($tag->id);
        }
        [, $few] = $this->captureQueries(fn () => $this->actingAs($admin)->get('/admin/dashboard')->assertOk());

        for ($i = 0; $i < 120; $i++) {
            $this->dated($admin, $i % 3 === 0, '2026-06-'.str_pad((string) (1 + $i % 14), 2, '0', STR_PAD_LEFT).' 08:00:00')->tags()->attach($tag->id);
        }
        $hydrated = ['task' => 0, 'tag' => 0];
        [$response, $many] = $this->captureQueries(fn () => $this->actingAs($admin)->get('/admin/dashboard')->assertOk());

        $this->assertSame(125, (int) $response->viewData('totalTasks'));
        $this->assertSame(0, $hydrated['task'], 'Statistics must not hydrate Task models');
        $this->assertSame(0, $hydrated['tag'], 'Statistics must not hydrate Tag models');
        $this->assertSame(count($few), count($many));
        $this->assertLessThanOrEqual(6, count($many), implode("\n", $many));
    }
}
