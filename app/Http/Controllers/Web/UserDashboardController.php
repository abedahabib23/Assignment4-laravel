<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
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

        // Statistics are computed by the database in one aggregate query over the user's own
        // (non soft-deleted) tasks instead of hydrating every task and filtering in PHP.
        $stats = Task::query()->toBase()
            ->where('user_id', $user->id)
            ->selectRaw('COUNT(*) as total, COALESCE(SUM(CASE WHEN is_completed = ? THEN 1 ELSE 0 END), 0) as completed', [true])
            ->first();

        $totalTasks = (int) $stats->total;
        $completedTasks = (int) $stats->completed;
        $pendingTasks = $totalTasks - $completedTasks;

        $completionRate = $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100) : 0;

        // The tasks table has no due_date or priority column (known limitation), so these
        // collections were always empty and overdue was always 0. They are kept, empty, to
        // preserve the view contract without querying columns that do not exist.
        $overdueTasks = 0;
        $todayTasks = new EloquentCollection();
        $upcomingTasks = new EloquentCollection();
        $highPriorityTasks = new EloquentCollection();

        // Recent activity: the five most recently updated tasks (ties keep id order, like the
        // previous stable in-memory sort), limited and ordered by the database.
        $recentActivity = Task::query()
            ->where('user_id', $user->id)
            ->orderByDesc('updated_at')
            ->orderBy('id')
            ->limit(5)
            ->get(['id', 'title', 'description', 'is_completed', 'user_id', 'created_at', 'updated_at']);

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
