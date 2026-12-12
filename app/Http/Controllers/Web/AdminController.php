<?php

namespace App\Http\Controllers\Web;

use App\Exports\UsersExport;
use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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

        // All figures are computed by the database over the admin's own (non soft-deleted) tasks,
        // the same scope as before, instead of hydrating every task and looping in PHP.
        $ownTasks = fn () => Task::query()->toBase()->where('user_id', $user->id);

        $today = Carbon::today();
        $tomorrow = Carbon::today()->addDay();

        // Basic statistics and "completed today" in a single aggregate query.
        $stats = $ownTasks()->selectRaw(
            'COUNT(*) as total,
             COALESCE(SUM(CASE WHEN is_completed = ? THEN 1 ELSE 0 END), 0) as completed,
             COALESCE(SUM(CASE WHEN is_completed = ? AND updated_at >= ? AND updated_at < ? THEN 1 ELSE 0 END), 0) as completed_today',
            // is_completed is bound (not written as the literal 1) so the query also runs on PostgreSQL's boolean type.
            [true, true, $today->toDateTimeString(), $tomorrow->toDateTimeString()]
        )->first();

        $totalTasks = (int) $stats->total;
        $completedTasks = (int) $stats->completed;
        $pendingTasks = $totalTasks - $completedTasks;
        $completionRate = $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100) : 0;
        $todayCompleted = (int) $stats->completed_today;

        // The tasks table has no due_date or priority column (known limitation), so overdue is
        // always 0 and the priority breakdown is all zeros, exactly as before.
        $overdueTasks = 0;

        // Average completion time (in days). Same formula as before (including its sign), but only
        // two timestamp columns of completed tasks are read - no models are hydrated.
        $completedDates = $ownTasks()
            ->where('is_completed', 1)
            ->whereNotNull('created_at')
            ->whereNotNull('updated_at')
            ->get(['created_at', 'updated_at']);

        $avgCompletionTime = $completedDates->isNotEmpty()
            ? round($completedDates->avg(function ($row) {
                return Carbon::parse($row->updated_at)->diffInDays(Carbon::parse($row->created_at));
            }))
            : 0;

        // Status distribution data
        $statusData = [
            'completed' => $completedTasks,
            'pending' => $pendingTasks
        ];

        // Priority breakdown (no priority column: every count is 0).
        $priorityData = [
            'low' => 0,
            'medium' => 0,
            'high' => 0,
        ];

        // Tasks created over time (last 30 days, today included): one grouped query instead of
        // filtering the whole collection once per day.
        $createdPerDay = $ownTasks()
            ->where('created_at', '>=', Carbon::today()->subDays(29)->toDateTimeString())
            ->where('created_at', '<', $tomorrow->toDateTimeString())
            ->selectRaw('DATE(created_at) as day, COUNT(*) as aggregate')
            ->groupByRaw('DATE(created_at)')
            ->pluck('aggregate', 'day');

        $timelineData = [];
        for ($i = 29; $i >= 0; $i--) {
            $date = Carbon::now()->subDays($i);

            $timelineData[] = [
                'date' => $date->format('M d'),
                'count' => (int) ($createdPerDay[$date->format('Y-m-d')] ?? 0)
            ];
        }

        // Without a priority column every task used to fall in the "medium" bucket, so its
        // completion rate equals the overall rate and the other buckets are empty (0).
        $completionByPriority = [
            'low' => 0,
            'medium' => $completionRate,
            'high' => 0,
        ];

        // Tag distribution (top 10): ordered by usage, ties by first use (task id, then tag id).
        $topTags = DB::table('tag_task')
            ->join('tags', 'tags.id', '=', 'tag_task.tag_id')
            ->join('tasks', 'tasks.id', '=', 'tag_task.task_id')
            ->where('tasks.user_id', $user->id)
            ->whereNull('tasks.deleted_at')
            ->groupBy('tags.id', 'tags.name')
            ->selectRaw('tags.name as name, COUNT(*) as uses, MIN(tag_task.task_id) as first_task')
            ->orderByDesc('uses')
            ->orderBy('first_task')
            ->orderBy('tags.id')
            ->limit(10)
            ->get()
            ->mapWithKeys(fn ($row) => [$row->name => (int) $row->uses])
            ->all();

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
            'topTags'
        ));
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
