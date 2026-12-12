<?php

namespace Tests\Feature;

use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTestData;
use Tests\TestCase;

/**
 * F03: Task must not eager-load tags and notes on every query, while every consumer that needs
 * them keeps its output and does not suffer N+1 queries.
 */
class TaskEagerLoadingTest extends TestCase
{
    use CreatesTestData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    /** $count tasks owned by $owner, each with two tags and two notes. */
    private function seedTasks(User $owner, int $count): void
    {
        $tags = [$this->makeTag('tag-a-'.$owner->id.'-'.$count), $this->makeTag('tag-b-'.$owner->id.'-'.$count)];
        for ($i = 0; $i < $count; $i++) {
            $task = $this->makeTask($owner, $i % 2 === 0);
            $task->tags()->attach([$tags[0]->id, $tags[1]->id]);
            $this->addNote($task, "note one $i");
            $this->addNote($task, "note two $i");
        }
    }

    public function test_plain_task_queries_do_not_load_relations(): void
    {
        $owner = $this->makeUser('customer');
        $this->seedTasks($owner, 3);

        [$tasks, $queries] = $this->captureQueries(fn () => Task::query()->get());

        $this->assertCount(3, $tasks);
        $this->assertCount(1, $queries, "Expected 1 statement, got:\n".implode("\n", $queries));
        $this->assertFalse($tasks->first()->relationLoaded('tags'));
        $this->assertFalse($tasks->first()->relationLoaded('notes'));
    }

    public function test_relations_are_still_available_on_demand(): void
    {
        $owner = $this->makeUser('customer');
        $this->seedTasks($owner, 1);

        $task = Task::query()->with(['tags', 'notes'])->first();

        $this->assertCount(2, $task->tags);
        $this->assertCount(2, $task->notes);
    }

    public function test_web_task_index_shows_tags_without_n_plus_one(): void
    {
        $admin = $this->makeUser('admin');
        $small = $this->makeUser('customer');
        $this->seedTasks($small, 2);
        $this->actingAs($admin);
        [, $few] = $this->captureQueries(fn () => $this->get('/tasks')->assertOk()->assertSee('tag-a-'.$small->id.'-2'));

        $big = $this->makeUser('customer');
        $this->seedTasks($big, 10);
        [, $many] = $this->captureQueries(fn () => $this->get('/tasks')->assertOk());

        $this->assertSame(count($few), count($many), 'Query count must not grow with the number of listed tasks');
    }

    public function test_web_task_detail_page_shows_tags_and_notes(): void
    {
        $admin = $this->makeUser('admin');
        $owner = $this->makeUser('customer');
        $this->seedTasks($owner, 1);
        $task = Task::query()->first();

        $this->actingAs($admin)->get("/tasks/{$task->id}")
            ->assertOk()
            ->assertSee('tag-a-'.$owner->id.'-1')
            ->assertSee('note one 0');
    }

    public function test_web_edit_page_preselects_the_task_tags(): void
    {
        $admin = $this->makeUser('admin');
        $owner = $this->makeUser('customer');
        $this->seedTasks($owner, 1);
        $task = Task::query()->first();

        $this->actingAs($admin)->get("/tasks/{$task->id}/edit")->assertOk()->assertSee('selected', false);
    }

    public function test_api_task_list_keeps_its_contract_and_does_not_grow_with_rows(): void
    {
        $user = $this->makeUser('customer');
        $this->seedTasks($user, 2);
        $this->actingAs($user, 'api');
        [$response, $few] = $this->captureQueries(fn () => $this->getJson('/api/tasks')->assertOk());

        $item = $response->json('data.data.0');
        $this->assertSame(2, $item['notes_count']);
        $this->assertSame(2, $item['tags_count']);
        $this->assertCount(2, $item['notes']);
        $this->assertCount(2, $item['tags']);
        $this->assertSame(['id', 'title', 'description', 'is_completed', 'created_at', 'updated_at', 'notes_count', 'tags_count', 'notes', 'tags'], array_keys($item));

        $this->seedTasks($user, 8);
        [, $many] = $this->captureQueries(fn () => $this->getJson('/api/tasks')->assertOk());

        $this->assertSame(count($few), count($many), 'API list query count must not grow with rows (N+1)');
    }

    public function test_api_task_show_and_update_keep_notes_and_tags(): void
    {
        $user = $this->makeUser('customer');
        $this->seedTasks($user, 1);
        $task = Task::query()->first();
        $this->actingAs($user, 'api');

        $this->getJson("/api/tasks/{$task->id}")->assertOk()->assertJsonCount(2, 'tags')->assertJsonCount(2, 'notes');
        $this->putJson("/api/tasks/{$task->id}", ['title' => 'Renamed'])->assertOk()
            ->assertJsonPath('title', 'Renamed')->assertJsonCount(2, 'tags')->assertJsonCount(2, 'notes');
    }

    public function test_api_restore_response_keeps_notes_and_tags(): void
    {
        $user = $this->makeUser('customer');
        $this->seedTasks($user, 1);
        $task = Task::query()->first();
        $task->delete();

        $this->actingAs($user, 'api')->postJson("/api/tasks/{$task->id}/restore")
            ->assertOk()
            ->assertJsonCount(2, 'data.notes')
            ->assertJsonCount(2, 'data.tags');
    }

    public function test_api_notes_list_keeps_task_with_tags_and_notes(): void
    {
        $user = $this->makeUser('customer');
        $this->seedTasks($user, 2);
        $this->actingAs($user, 'api');

        $response = $this->getJson('/api/notes')->assertOk();
        $task = $response->json('data.data.0.task');

        $this->assertArrayHasKey('tags', $task);
        $this->assertArrayHasKey('notes', $task);
        $this->assertCount(2, $task['tags']);
        $this->assertCount(2, $task['notes']);
    }

    public function test_admin_dashboard_tag_chart_still_works_without_n_plus_one(): void
    {
        $admin = $this->makeUser('admin');
        $this->seedTasks($admin, 2);
        $this->actingAs($admin);
        [$response, $few] = $this->captureQueries(fn () => $this->get('/admin/dashboard')->assertOk());
        $this->assertSame(['tag-a-'.$admin->id.'-2' => 2, 'tag-b-'.$admin->id.'-2' => 2], $response->viewData('topTags'));

        $this->seedTasks($admin, 8);
        [, $many] = $this->captureQueries(fn () => $this->get('/admin/dashboard')->assertOk());

        $this->assertSame(count($few), count($many), 'Admin dashboard query count must not grow with rows (N+1)');
    }
}
