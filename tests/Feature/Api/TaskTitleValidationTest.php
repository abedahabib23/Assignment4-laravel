<?php

namespace Tests\Feature\Api;

use App\Events\TaskCreated;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesTestData;
use Tests\TestCase;

/**
 * F08: title is mandatory when creating a task (422, never a database 500) while partial
 * updates that do not send a title keep working.
 */
class TaskTitleValidationTest extends TestCase
{
    use CreatesTestData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Event::fake([TaskCreated::class]);
        $this->actingAs($this->makeUser('customer'), 'api');
    }

    public static function invalidTitles(): array
    {
        return [
            'missing' => [[]],
            'empty string' => [['title' => '']],
            'null' => [['title' => null]],
            'whitespace only' => [['title' => '   ']],
            'array' => [['title' => ['a']]],
            'integer' => [['title' => 123]],
            'too long (256)' => [['title' => str_repeat('x', 256)]],
        ];
    }

    #[DataProvider('invalidTitles')]
    public function test_creating_a_task_with_an_invalid_title_returns_422_and_stores_nothing(array $payload): void
    {
        $this->postJson('/api/tasks', $payload + ['description' => 'Synthetic'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title']);

        $this->assertSame(0, Task::count());
    }

    public function test_valid_task_creation_still_works(): void
    {
        $this->postJson('/api/tasks', ['title' => 'Valid title'])
            ->assertCreated()
            ->assertJsonPath('title', 'Valid title');

        $this->assertSame(1, Task::count());
    }

    public function test_title_of_exactly_255_characters_is_accepted(): void
    {
        $this->postJson('/api/tasks', ['title' => str_repeat('x', 255)])->assertCreated();
    }

    public function test_partial_update_without_a_title_keeps_the_existing_title(): void
    {
        $task = $this->makeTask(User::first(), false, ['title' => 'Original']);

        $this->putJson("/api/tasks/{$task->id}", ['description' => 'Changed only the description'])
            ->assertOk()
            ->assertJsonPath('title', 'Original')
            ->assertJsonPath('description', 'Changed only the description');

        $this->patchJson("/api/tasks/{$task->id}", ['is_completed' => true])->assertOk()->assertJsonPath('title', 'Original');
        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => 'Original', 'is_completed' => 1]);
    }

    public function test_update_can_still_change_the_title(): void
    {
        $task = $this->makeTask(User::first(), false, ['title' => 'Original']);

        $this->putJson("/api/tasks/{$task->id}", ['title' => 'Renamed'])->assertOk()->assertJsonPath('title', 'Renamed');
    }

    #[DataProvider('blankTitles')]
    public function test_update_with_a_blank_title_is_rejected_instead_of_failing_in_the_database(mixed $title): void
    {
        $task = $this->makeTask(User::first(), false, ['title' => 'Original']);

        $this->putJson("/api/tasks/{$task->id}", ['title' => $title])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['title']);

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => 'Original']);
    }

    public static function blankTitles(): array
    {
        return ['empty string' => [''], 'null' => [null]];
    }
}
