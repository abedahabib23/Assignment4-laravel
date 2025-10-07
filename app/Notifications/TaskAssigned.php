<?php

namespace App\Notifications;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Messages\MailMessage;

class TaskAssigned extends Notification implements ShouldQueue
{
    use Queueable;

    public $task;

    public function __construct(Task $task)
    {
        $this->task = $task;
    }

    // Delivery channels
    public function via($notifiable)
    {
        return ['database', 'broadcast'];
    }

    // Database notification
    public function toDatabase($notifiable)
    {
        return [
            'task_id' => $this->task->id,
            'title' => $this->task->title,
            'message' => "A new task has been assigned to you."
        ];
    }

    // Broadcast notification
    public function toBroadcast($notifiable)
    {
        return new BroadcastMessage([
            'task_id' => $this->task->id,
            'title' => $this->task->title,
            'message' => "A new task has been assigned to you."
        ]);
    }

    // Mail optional
    public function toMail($notifiable)
    {
        return (new MailMessage)
                    ->subject('New Task Assigned')
                    ->line("You have been assigned a new task: {$this->task->title}")
                    ->action('View Task', url("/tasks/{$this->task->id}"));
    }
}
