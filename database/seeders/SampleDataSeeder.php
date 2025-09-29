<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Task;
use App\Models\Note;
use App\Models\Tag;

class SampleDataSeeder extends Seeder
{
    public function run()
    {
        // Users
        $manager = User::factory()->create([
            'name' => 'Manager User',
            'email' => 'manager@example.com',
        ]);

        $customer = User::factory()->create([
            'name' => 'Customer User',
            'email' => 'customer@example.com',
        ]);

        // Tags
        $tag1 = Tag::create(['name' => 'Work']);
        $tag2 = Tag::create(['name' => 'Personal']);

        // Tasks
        $task1 = Task::create([
            'title' => 'Finish Laravel project',
            'description' => 'Complete the backend API',
            'is_completed' => 0,
            'user_id' => $manager->id,
        ]);

        $task2 = Task::create([
            'title' => 'Buy groceries',
            'description' => 'Milk, Bread, Eggs',
            'is_completed' => 0,
            'user_id' => $customer->id,
        ]);

        // Attach Tags
        $task1->tags()->attach([$tag1->id]);
        $task2->tags()->attach([$tag2->id]);

        // Notes
        Note::create([
            'task_id' => $task1->id,
            'content' => 'API endpoints done',
        ]);

        Note::create([
            'task_id' => $task2->id,
            'content' => 'Remember to buy milk',
        ]);
    }
}
