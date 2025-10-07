<?php

namespace App\Notifications;

use App\Models\Task;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Messages\MailMessage;

class TaskResponseNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public $task;
    public $respondent;
    public $status;

    /**
     * Create a new notification instance.
     */
    public function __construct(Task $task, User $respondent, string $status)
    {
        $this->task = $task;
        $this->respondent = $respondent;
        $this->status = $status;
    }

    /**
     * Get the notification's delivery channels.
     */
    public function via($notifiable): array
    {
        return ['database', 'broadcast'];
    }

    /**
     * Get the array representation of the notification for database.
     */
    public function toDatabase($notifiable): array
    {
        return [
            'task_id' => $this->task->id,
            'title' => $this->task->title,
            'respondent_name' => $this->respondent->name,
            'respondent_id' => $this->respondent->id,
            'status' => $this->status,
            'message' => $this->getMessage()
        ];
    }

    /**
     * Get the broadcastable representation of the notification.
     */
    public function toBroadcast($notifiable): BroadcastMessage
    {
        return new BroadcastMessage([
            'task_id' => $this->task->id,
            'title' => $this->task->title,
            'respondent_name' => $this->respondent->name,
            'respondent_id' => $this->respondent->id,
            'status' => $this->status,
            'message' => $this->getMessage()
        ]);
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail($notifiable): MailMessage
    {
        $actionText = $this->status === 'accepted' ? 'accepted' : 'rejected';

        return (new MailMessage)
            ->subject("Task {$actionText}: {$this->task->title}")
            ->greeting("Hello {$notifiable->name}!")
            ->line("{$this->respondent->name} has {$actionText} the task: {$this->task->title}")
            ->action('View Task', url("/tasks/{$this->task->id}"))
            ->line('Thank you for using our task management system!');
    }

    /**
     * Get the message based on status.
     */
    private function getMessage(): string
    {
        if ($this->status === 'accepted') {
            return "{$this->respondent->name} has accepted your task.";
        } else {
            return "{$this->respondent->name} has rejected your task.";
        }
    }
}
