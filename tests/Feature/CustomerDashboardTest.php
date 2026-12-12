<?php

namespace Tests\Feature;

use App\Models\Note;
use App\Models\Tag;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTestData;
use Tests\TestCase;

/**
 * F04: the customer dashboard must compute its numbers in SQL and hydrate only what it displays.
 */
class CustomerDashboardTest extends TestCase
{
    use CreatesTestData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    /** Run the request and count hydrated models per class. */
    private function dashboard($user): array
    {
        $hydrated = ['task' => 0, 'note' => 0, 'tag' => 0];
        Task::retrieved(function () use (&$hydrated) { $hydrated['task']++; });
        Note::retrieved(function () use (&$hydrated) { $hydrated['note']++; });
        Tag::retrieved(function () use (&$hydrated) { $hydrated['tag']++; });

        [$response, $queries] = $this->captureQueries(fn () => $this->actingAs($user)->get('/dashboard')->assertOk());

        return [$response, $hydrated, $queries];
    }

    public function test_statistics_are_correct_and_scoped_to_the_user(): void
    {
        $user = $this->makeUser('customer');
        $other = $this->makeUser('customer');
        $this->makeTasks($user, 3, 4);
        $this->makeTasks($other, 9, 9);
        $this->makeTask($user, true)->delete(); // soft deleted tasks are not counted

        [$response] = $this->dashboard($user);

        $this->assertSame(7, (int) $response->viewData('totalTasks'));
        $this->assertSame(3, (int) $response->viewData('completedTasks'));
        $this->assertSame(4, (int) $response->viewData('pendingTasks'));
        $this->assertSame(0, (int) $response->viewData('overdueTasks'));
        $this->assertEquals(43, $response->viewData('completionRate'));
        $this->assertEquals(['completed' => 3, 'pending' => 4], $response->viewData('chartData'));
        $response->assertSee('Welcome back, '.$user->name);
    }

    public function test_empty_dataset(): void
    {
        $user = $this->makeUser('customer');

        [$response] = $this->dashboard($user);

        $this->assertSame(0, (int) $response->viewData('totalTasks'));
        $this->assertSame(0, (int) $response->viewData('completedTasks'));
        $this->assertSame(0, (int) $response->viewData('pendingTasks'));
        $this->assertEquals(0, $response->viewData('completionRate'));
        $this->assertCount(0, $response->viewData('recentActivity'));
        $this->assertCount(0, $response->viewData('todayTasks'));
        $this->assertCount(0, $response->viewData('upcomingTasks'));
        $this->assertCount(0, $response->viewData('highPriorityTasks'));
    }

    public function test_recent_activity_contains_the_five_most_recently_updated_own_tasks(): void
    {
        $user = $this->makeUser('customer');
        $other = $this->makeUser('customer');
        $expected = [];
        for ($i = 1; $i <= 8; $i++) {
            $task = $this->makeTask($user, false, ['title' => "own $i"]);
            Task::withoutTimestamps(fn () => $task->forceFill(['updated_at' => Carbon::parse('2026-01-01')->addDays($i)])->save());
            $expected["own $i"] = $i;
        }
        $foreign = $this->makeTask($other, false, ['title' => 'foreign newest']);
        Task::withoutTimestamps(fn () => $foreign->forceFill(['updated_at' => Carbon::parse('2027-01-01')])->save());

        [$response] = $this->dashboard($user);

        $this->assertSame(['own 8', 'own 7', 'own 6', 'own 5', 'own 4'], $response->viewData('recentActivity')->pluck('title')->values()->all());
    }

    public function test_only_five_models_are_hydrated_for_a_large_dataset(): void
    {
        $user = $this->makeUser('customer');
        $tag = $this->makeTag('bulk');
        for ($i = 0; $i < 150; $i++) {
            $task = $this->makeTask($user, $i % 3 === 0);
            $task->tags()->attach($tag->id);
            $this->addNote($task);
        }

        [$response, $hydrated] = $this->dashboard($user);

        $this->assertSame(150, (int) $response->viewData('totalTasks'));
        $this->assertSame(50, (int) $response->viewData('completedTasks'));
        $this->assertSame(100, (int) $response->viewData('pendingTasks'));
        $this->assertEquals(33, $response->viewData('completionRate'));
        $this->assertLessThanOrEqual(5, $hydrated['task'], 'Only the five recent activity tasks may be hydrated');
        $this->assertSame(0, $hydrated['note']);
        $this->assertSame(0, $hydrated['tag']);
    }

    public function test_query_count_does_not_depend_on_the_number_of_tasks(): void
    {
        $user = $this->makeUser('customer');
        $this->makeTasks($user, 2, 3);
        [, , $few] = $this->dashboard($user);

        $this->makeTasks($user, 30, 30);
        [, , $many] = $this->dashboard($user);

        $this->assertSame(count($few), count($many));
    }

    public function test_assigned_tasks_are_still_listed(): void
    {
        $user = $this->makeUser('customer');
        $owner = $this->makeUser('teacher');
        $task = $this->makeTask($owner, false, ['title' => 'Assigned to me']);
        $user->assignedTasks()->attach($task->id, ['status' => 'pending']);

        [$response] = $this->dashboard($user);

        $this->assertCount(1, $response->viewData('assignedTasks'));
        $response->assertSee('Assigned to me');
    }
}
