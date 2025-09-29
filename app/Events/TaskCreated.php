<?php

namespace App\Events;

use App\Models\Task;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow; // Use this for immediate broadcasting

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class TaskCreated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $task;

    public function __construct(Task $task)
    {
        $this->task = $task;
        Log::info('TaskCreated event initialized for task ID: ' . $task->id);

    }
    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new Channel('tasks') // Public channel - easy to test
        ];
    }

      /**
     * The event's broadcast name (optional - customize the event name)
     */
    public function broadcastAs()
    {
        return 'task.created';
    }

    /**
     * Get the data to broadcast (optional - customize broadcast data)
     */
     public function broadcastWith()
    {
        $data = [
            'task_id' => $this->task->id,
            'title' => $this->task->title,
            'message' => 'A new task was created!',
            'created_at' => $this->task->created_at,
        ];

        Log::info('TaskCreated broadcasting data: ', $data);
        return $data;
    }
}

