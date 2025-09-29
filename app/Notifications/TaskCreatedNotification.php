<?php

namespace App\Notifications;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\BroadcastMessage;


class TaskCreatedNotification extends Notification
{
    use Queueable;

      protected $task;

    public function __construct(Task $task)
    {
        $this->task = $task;
    }


    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database','broadcast'];
        // mail
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail($notifiable)
    {
        return (new MailMessage)
                    ->subject('New Task Created')
                    ->line('A new task has been created: ' . $this->task->title)
                    ->action('View Task', url('/tasks/' . $this->task->id));
    }

    public function toArray($notifiable)
    {
        return [
            'task_id' => $this->task->id,
            'title' => $this->task->title,
        ];
    }


    public function toBroadcast($notifiable): BroadcastMessage
{
    return new BroadcastMessage([
        'task_id' => $this->task->id,
        'title'   => $this->task->title,
        'message' => 'A new task was created!',
    ]);
}
}
