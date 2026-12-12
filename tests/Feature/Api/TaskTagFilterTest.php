<?php

namespace Tests\Feature\Api;

use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesTestData;
use Tests\TestCase;

/**
 * F07: GET /api/tasks?tags= must accept the documented comma-separated IDs (and the array form),
 * ignore an empty filter and answer 422 (never 500) for invalid input.
 */
class TaskTagFilterTest extends TestCase
{
    use CreatesTestData;
    use RefreshDatabase;

    private array $tag = [];
    private array $task = [];

    protected function setUp(): void
    {
        parent::setUp();
        $user = $this->makeUser('customer');
        $this->tag[1] = $this->makeTag('one')->id;
        $this->tag[2] = $this->makeTag('two')->id;

        $this->task['A'] = $this->makeTask($user, false, ['title' => 'A', 'description' => null])->id; // tag 1
        $this->task['B'] = $this->makeTask($user, false, ['title' => 'B', 'description' => null])->id; // tag 2
        $this->task['C'] = $this->makeTask($user, false, ['title' => 'C', 'description' => null])->id; // tags 1 and 2
        $this->task['D'] = $this->makeTask($user, false, ['title' => 'D', 'description' => null])->id; // no tag
        Task::find($this->task['A'])->tags()->attach($this->tag[1]);
        Task::find($this->task['B'])->tags()->attach($this->tag[2]);
        Task::find($this->task['C'])->tags()->attach([$this->tag[1], $this->tag[2]]);

        $this->actingAs($user, 'api');
    }

    private function titles(string $query): array
    {
        $titles = $this->getJson('/api/tasks'.$query)->assertOk()->json('data.data.*.title');
        sort($titles);

        return $titles;
    }

    public function test_single_tag(): void
    {
        $this->assertSame(['A', 'C'], $this->titles("?tags={$this->tag[1]}"));
    }

    public function test_multiple_comma_separated_tags_match_any_of_them(): void
    {
        $this->assertSame(['A', 'B', 'C'], $this->titles("?tags={$this->tag[1]},{$this->tag[2]}"));
    }

    public function test_comma_separated_tags_tolerate_spaces_and_empty_items(): void
    {
        $this->assertSame(['A', 'B', 'C'], $this->titles("?tags={$this->tag[1]}, {$this->tag[2]},"));
    }

    public function test_array_form_still_works(): void
    {
        $this->assertSame(['A', 'B', 'C'], $this->titles("?tags[]={$this->tag[1]}&tags[]={$this->tag[2]}"));
        $this->assertSame(['B', 'C'], $this->titles("?tags[]={$this->tag[2]}"));
    }

    public function test_empty_or_missing_filter_returns_everything(): void
    {
        $all = ['A', 'B', 'C', 'D'];
        $this->assertSame($all, $this->titles(''));
        $this->assertSame($all, $this->titles('?tags='));
        $this->assertSame($all, $this->titles('?tags[]='));
        $this->assertSame($all, $this->titles('?tags=,'));
    }

    public function test_tag_without_matching_tasks_returns_an_empty_list(): void
    {
        $this->assertSame([], $this->titles('?tags=999999'));
    }

    public function test_filter_combines_with_other_filters(): void
    {
        $this->assertSame(['C'], $this->titles("?tags={$this->tag[1]},{$this->tag[2]}&search=C"));
    }

    #[DataProvider('invalidFilters')]
    public function test_invalid_filter_returns_422_not_500(string $query, string $errorKey): void
    {
        $this->getJson('/api/tasks'.$query)
            ->assertStatus(422)
            ->assertJsonValidationErrors([$errorKey]);
    }

    public static function invalidFilters(): array
    {
        return [
            'letters' => ['?tags=abc', 'tags.0'],
            'mixed' => ['?tags=1,abc', 'tags.1'],
            'zero' => ['?tags=0', 'tags.0'],
            'negative' => ['?tags=-3', 'tags.0'],
            'decimal' => ['?tags=1.5', 'tags.0'],
            'array with text' => ['?tags[]=x', 'tags.0'],
            'nested array' => ['?tags[][]=1', 'tags.0'],
        ];
    }
}
