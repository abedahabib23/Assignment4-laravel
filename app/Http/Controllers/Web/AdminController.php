<?php

namespace App\Http\Controllers\Web;

use App\Exports\UsersExport;
use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Maatwebsite\Excel\Facades\Excel;

class AdminController extends Controller
{
        use \Illuminate\Foundation\Auth\Access\AuthorizesRequests;

     public function index()
    {
        // $this->authorize('access', Auth::user());
        $user = Auth::user();
       if ($user->role->value !== 'admin') {
        abort(403, 'You are not authorized to access the admin dashboard.');
    }

        $user = Auth::user();

        // Get all tasks for the authenticated user
        $allTasks = Task::with('tags')->where('user_id', $user->id)->get();

        // Basic statistics
        $totalTasks = $allTasks->count();
        $completedTasks = $allTasks->where('is_completed', 1)->count();
        $pendingTasks = $totalTasks - $completedTasks;
        $completionRate = $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100) : 0;

        // Today's completed tasks
        $todayCompleted = $allTasks->filter(function ($task) {
            return $task->is_completed &&
                   $task->updated_at &&
                   Carbon::parse($task->updated_at)->isToday();
        })->count();

        // Overdue tasks
        $overdueTasks = $allTasks->filter(function ($task) {
            if (!$task->due_date || $task->is_completed) return false;
            return Carbon::parse($task->due_date)->lt(Carbon::now());
        })->count();

        // Average completion time (in days)
        $completedWithDates = $allTasks->filter(function ($task) {
            return $task->is_completed && $task->created_at && $task->updated_at;
        });

        $avgCompletionTime = $completedWithDates->count() > 0
            ? round($completedWithDates->avg(function ($task) {
                return Carbon::parse($task->updated_at)->diffInDays(Carbon::parse($task->created_at));
            }))
            : 0;

        // Status distribution data
        $statusData = [
            'completed' => $completedTasks,
            'pending' => $pendingTasks
        ];

        // Priority breakdown
        $priorityData = [
            'low' => $allTasks->where('priority', 'low')->count(),
            'medium' => $allTasks->where('priority', 'medium')->count(),
            'high' => $allTasks->where('priority', 'high')->count(),
        ];

        // Tasks created over time (last 30 days)
        $timelineData = [];
        for ($i = 29; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i);
            $dateStr = $date->format('Y-m-d');
            $count = $allTasks->filter(function ($task) use ($dateStr) {
                return $task->created_at &&
                       Carbon::parse($task->created_at)->format('Y-m-d') === $dateStr;
            })->count();

            $timelineData[] = [
                'date' => $date->format('M d'),
                'count' => $count
            ];
        }

        // Completion rate by priority
        $completionByPriority = [
            'low' => $this->getCompletionRateByPriority($allTasks, 'low'),
            'medium' => $this->getCompletionRateByPriority($allTasks, 'medium'),
            'high' => $this->getCompletionRateByPriority($allTasks, 'high'),
        ];

        // Tag distribution (top 10)
        $tagCounts = [];
        foreach ($allTasks as $task) {
            if ($task->tags) {
                foreach ($task->tags as $tag) {
                    $tagName = $tag->name;
                    if (!isset($tagCounts[$tagName])) {
                        $tagCounts[$tagName] = 0;
                    }
                    $tagCounts[$tagName]++;
                }
            }
        }


        $customers = User::where('role', 'customer')->get();

        arsort($tagCounts);
        $topTags = array_slice($tagCounts, 0, 10, true);

        return view('admin.index', compact(
            'totalTasks',
            'completedTasks',
            'pendingTasks',
            'completionRate',
            'todayCompleted',
            'overdueTasks',
            'avgCompletionTime',
            'statusData',
            'priorityData',
            'timelineData',
            'completionByPriority',
            'topTags',
            'customers'
        ));
    }

    /**
     * Calculate completion rate for a specific priority.
     */
    private function getCompletionRateByPriority($tasks, $priority)
    {
        $priorityTasks = $tasks->filter(function ($task) use ($priority) {
            return ($task->priority ?? 'medium') === $priority;
        });

        if ($priorityTasks->count() === 0) {
            return 0;
        }

        $completed = $priorityTasks->where('is_completed', 1)->count();
        return round(($completed / $priorityTasks->count()) * 100);
    }


    public function showAllusers(){
          $users = User::latest()->paginate(10);
        return view('users.index', compact('users'));
    }

       public function export()
    {
        return Excel::download(new UsersExport(), 'users.xlsx');
    }
}
