<?php

namespace Tests\Feature\Api;

use App\Events\TaskCreated;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\Concerns\CreatesTestData;
use Tests\TestCase;

/**
 * F02: POST /api/tasks must return the created task (HTTP 201 JSON), not an empty 200.
 */
class TaskCreateResponseTest extends TestCase
{
    use CreatesTestData;
    use RefreshDatabase;

    public function test_creating_a_task_returns_201_with_the_expected_json(): void
    {
        Event::fake([TaskCreated::class]);
        $user = $this->makeUser('customer');
        $tag = $this->makeTag('urgent');

        $response = $this->actingAs($user, 'api')->postJson('/api/tasks', [
            'title' => 'Write report',
            'description' => 'Synthetic',
            'tags' => [$tag->id],
        ]);

        $response->assertCreated()
            ->assertJsonStructure(['id', 'title', 'tags'])
            ->assertJsonPath('title', 'Write report')
            ->assertJsonPath('tags', ['urgent']);
        $this->assertNotEmpty($response->getContent());
    }

    public function test_the_task_is_persisted_exactly_once_for_the_authenticated_user(): void
    {
        Event::fake([TaskCreated::class]);
        $user = $this->makeUser('customer');
        $tag = $this->makeTag('urgent');

        $id = $this->actingAs($user, 'api')
            ->postJson('/api/tasks', ['title' => 'Only once', 'tags' => [$tag->id]])
            ->assertCreated()
            ->json('id');

        $this->assertSame(1, Task::count());
        $this->assertDatabaseHas('tasks', ['id' => $id, 'title' => 'Only once', 'user_id' => $user->id]);
        $this->assertDatabaseHas('tag_task', ['task_id' => $id, 'tag_id' => $tag->id]);
        Event::assertDispatchedTimes(TaskCreated::class, 1);
    }

    public function test_task_without_tags_is_created_with_an_empty_tag_list(): void
    {
        Event::fake([TaskCreated::class]);
        $user = $this->makeUser('customer');

        $this->actingAs($user, 'api')
            ->postJson('/api/tasks', ['title' => 'No tags'])
            ->assertCreated()
            ->assertJsonPath('tags', []);
    }
}
