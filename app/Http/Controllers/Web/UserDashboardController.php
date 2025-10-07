<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserDashboardController extends Controller
{
     /**
     * Display the dashboard.
     */
    public function index()
    {
        $user = Auth::user();

        // Get all tasks for the authenticated user
        $query = Task::where('user_id', $user->id);

        $allTasks = $query->get();

        // Calculate statistics
        $totalTasks = $allTasks->count();
        $completedTasks = $allTasks->where('is_completed', 1)->count();
        $pendingTasks = $totalTasks - $completedTasks;

        // Calculate overdue tasks
        $now = Carbon::now();
        $overdueTasks = $allTasks->filter(function ($task) use ($now) {
            if (!$task->due_date || $task->is_completed) {
                return false;
            }
            return Carbon::parse($task->due_date)->lt($now);
        })->count();

        $completionRate = $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100) : 0;

        // Get today's tasks
        $today = Carbon::today();
        $todayTasks = $allTasks->filter(function ($task) use ($today) {
            if (!$task->due_date) {
                return false;
            }
            return Carbon::parse($task->due_date)->isSameDay($today);
        })->sortBy('is_completed');

        // Get upcoming tasks (next 7 days, excluding today)
        $nextWeek = Carbon::today()->addDays(7);
        $upcomingTasks = $allTasks->filter(function ($task) use ($today, $nextWeek) {
            if (!$task->due_date || $task->is_completed) {
                return false;
            }
            $dueDate = Carbon::parse($task->due_date);
            return $dueDate->gt($today) && $dueDate->lte($nextWeek);
        })->sortBy('due_date')->take(5);

        // Get high priority tasks (not completed)
        $highPriorityTasks = $allTasks->filter(function ($task) {
            return $task->priority === 'high' && !$task->is_completed;
        })->sortBy('due_date')->take(5);

        // Get recent activity (recently updated tasks)
        $recentActivity = $allTasks->sortByDesc('updated_at')->take(5);

        // Get assigned tasks (tasks where user is an assignee)
        $assignedTasks = $user->assignedTasks()
                             ->with(['user', 'assignees'])
                             ->orderBy('created_at', 'desc')
                             ->take(5)
                             ->get();

        // Chart data for progress
        $chartData = [
            'completed' => $completedTasks,
            'pending' => $pendingTasks
        ];


         // Get unread notifications (limit to 5 for dropdown)
    $notifications = $user->unreadNotifications()->take(5)->get();
    $unreadCount = $user->unreadNotifications()->count();

        return view('user.index', compact(
            'user',
            'totalTasks',
            'completedTasks',
            'pendingTasks',
            'overdueTasks',
            'completionRate',
            'todayTasks',
            'upcomingTasks',
            'highPriorityTasks',
            'recentActivity',
            'assignedTasks',
            'chartData',
            'notifications',
            'unreadCount'
        ));
    }

    /**
     * Toggle task status from dashboard.
     */
    public function toggleTask(Task $task)
    {
        // Check authorization
        if ($task->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        $task->update([
            'is_completed' => !$task->is_completed
        ]);

        return redirect()->back()
            ->with('success', 'Task status updated successfully');
    }




    // Add method to mark notification as read
public function markAsRead($notificationId)
{
    $notification = Auth::user()
        ->notifications()
        ->where('id', $notificationId)
        ->first();

    if ($notification) {
        $notification->markAsRead();
    }

    return redirect()->back();
}

// Mark all as read
public function markAllAsRead()
{
    Auth::user()->unreadNotifications->markAsRead();

    return redirect()->back()->with('success', 'All notifications marked as read');
}
}
