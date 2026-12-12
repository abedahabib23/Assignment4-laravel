<?php

namespace Tests\Concerns;

use App\Enums\UserRole;
use App\Models\Note;
use App\Models\Tag;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Deterministic synthetic data helpers (the project only ships a UserFactory).
 */
trait CreatesTestData
{
    protected function makeUser(string $role = 'customer', array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->forceFill(['role' => UserRole::from($role)])->save();

        return $user->refresh();
    }

    protected function makeTask(User $owner, bool $completed = false, array $attributes = []): Task
    {
        return Task::create(array_merge([
            'title' => 'Task '.fake()->unique()->numberBetween(1, 1_000_000),
            'description' => 'Synthetic description',
            'is_completed' => $completed,
            'user_id' => $owner->id,
        ], $attributes));
    }

    /** Create $done completed and $pending pending tasks for $owner. */
    protected function makeTasks(User $owner, int $done, int $pending): void
    {
        for ($i = 0; $i < $done; $i++) {
            $this->makeTask($owner, true);
        }
        for ($i = 0; $i < $pending; $i++) {
            $this->makeTask($owner, false);
        }
    }

    protected function makeTag(string $name): Tag
    {
        return Tag::create(['name' => $name]);
    }

    protected function addNote(Task $task, string $content = 'Synthetic note'): Note
    {
        return Note::forceCreate(['task_id' => $task->id, 'content' => $content]);
    }

    /** Count SQL statements executed while running $callback. Returns [result, statements]. */
    protected function captureQueries(callable $callback): array
    {
        $statements = [];
        DB::listen(function ($query) use (&$statements) {
            $statements[] = $query->sql;
        });
        $result = $callback();

        return [$result, $statements];
    }
}
