<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Tag;
use App\Models\Task;
use App\Notifications\TaskAssigned;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class TaskController extends Controller
{
    use \Illuminate\Foundation\Auth\Access\AuthorizesRequests;

    /**
     * Display a listing of the tasks.
     */
    public function index(Request $request)
    {
        // The index view renders each task's tags, so load them in one query (notes are not shown).
        $query = Task::query()->with('tags');

                $this->authorize('viewAny', Task::class);

        // if (Gate::denies('viewAny', Task::class)) {
        //     abort(403, 'Unauthorized');
        // }
        // Filter by user role
        $user = Auth::user();
        $role = $user->role->value;
        if ($role === 'teacher') {
            $query->where('user_id', $user->id);
        }

        // Search filter
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Status filter
        if ($request->filled('is_completed')) {
            $query->where('is_completed', $request->is_completed);
        }

        // Sorting
        $sortBy = $request->get('sort_by', 'created_at');
        $sortOrder = $request->get('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        // Pagination
        $tasks = $query->paginate(10)->withQueryString();

        // Calculate statistics
        // One aggregate query over the same visibility scope. (The previous code reused a single
        // builder, so the where clauses accumulated and "pending" was always 0.)
        $statsQuery = Task::query()->toBase();
        if ($user->role->value === 'teacher') {
            $statsQuery->where('user_id', $user->id);
        }

        $stats = $statsQuery
            ->selectRaw('COUNT(*) as total, COALESCE(SUM(CASE WHEN is_completed = ? THEN 1 ELSE 0 END), 0) as completed', [true])
            ->first();

        $totalTasks = (int) $stats->total;
        $completedTasks = (int) $stats->completed;
        $pendingTasks = $totalTasks - $completedTasks;
        $completionRate = $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100) : 0;


            // Get unread notifications (limit to 5 for dropdown)
    $notifications = $user->unreadNotifications()->take(5)->get();
    $unreadCount = $user->unreadNotifications()->count();
        return view('tasks.index', compact(
            'tasks',
            'totalTasks',
            'completedTasks',
            'pendingTasks',
            'completionRate',
            'notifications',
            'unreadCount'
        ));
    }

    /**
     * Show the form for creating a new task.
     */
    public function create()
    {
        $this->authorize('create', Task::class);
        $tags = Tag::all();

        return view('tasks.create',compact('tags'));
    }

    /**
     * Store a newly created task in storage.
     */
    public function store(Request $request)
    {
                $this->authorize('create', Task::class);

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'due_date' => 'nullable|date',
            'priority' => 'nullable|in:low,medium,high',
            'is_completed' => 'nullable|boolean',
        ]);

        $validated['user_id'] = Auth::id();
        $validated['is_completed'] = $request->has('is_completed') ? 1 : 0;

        $task =  Task::create($validated);
        $task->tags()->sync($request->tags);

        return redirect()->route('tasks.index')
            ->with('success', 'Task created successfully');
    }

    /**
     * Display the specified task.
     */
    public function show(Task $task)
    {
                // $this->authorize('view', $task);

        // Check authorization
        if (Auth::user()->role->value === 'teacher' && $task->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }
         $task->load(['user', 'tags', 'assignees', 'notes']);


        return view('tasks.show', compact('task'));
    }

    /**
     * Show the form for editing the specified task.
     */
    public function edit(Task $task)
    {
                $this->authorize('update', $task);
        $task->loadMissing('tags');
    $tags = Tag::all();

        // // Check authorization
        // if (Auth::user()->role === 'teacher' && $task->user_id !== Auth::id()) {
        //     abort(403, 'Unauthorized action.');
        // }

        return view('tasks.edit', compact('task','tags'));
    }

    /**
     * Update the specified task in storage.
     */
    public function update(Request $request, Task $task)
    {
                $this->authorize('update', $task);

        // // Check authorization
        // if (Auth::user()->role === 'teacher' && $task->user_id !== Auth::id()) {
        //     abort(403, 'Unauthorized action.');
        // }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'due_date' => 'nullable|date',
            'priority' => 'nullable|in:low,medium,high',
            'is_completed' => 'nullable|boolean',
        ]);

        $validated['is_completed'] = $request->has('is_completed') ? 1 : 0;

        $task->update($validated);
        $task->tags()->sync($request->tags ?? []);


        return redirect()->route('tasks.index')
            ->with('success', 'Task updated successfully');
    }

    /**
     * Toggle task completion status.
     */
    public function toggleStatus(Task $task)
    {
        // Check authorization
        if (Auth::user()->value === 'teacher' && $task->user_id !== Auth::id()) {
            abort(403, 'Unauthorized action.');
        }

        $task->update([
            'is_completed' => !$task->is_completed
        ]);

        return redirect()->back()
            ->with('success', 'Task status updated successfully');
    }

    /**
     * Remove the specified task from storage.
     */
    public function destroy(Task $task)
    {
        // Check authorization
        // if (Auth::user()->role === 'teacher' && $task->user_id !== Auth::id()) {
        //     abort(403, 'Unauthorized action.');
        // }

        $this->authorize('delete', $task);


        $task->delete();

        return redirect()->route('tasks.index')
            ->with('success', 'Task deleted successfully');
    }





      public function assignUsersForm(Task $task)
    {
        // Only task owner can assign users
        if ($task->user_id !== Auth::id() && Auth::user()->role->value !== 'admin') {
            abort(403, 'Unauthorized action.');
        }

        // Get all users except the task creator
        $users = \App\Models\User::where('id', '!=', $task->user_id)
                                //   ->where('role', '!=', 'customer')
                                  ->get();

        // Get already assigned users with their status
        $assignedUserIds = $task->assignees->pluck('id')->toArray();

        return view('tasks.assign-users', compact('task', 'users', 'assignedUserIds'));
    }

    /**
     * Assign users to a task.
     */
    public function assignUsers(Request $request, Task $task)
    {
        // Only task owner can assign users
        if ($task->user_id !== Auth::id() && Auth::user()->role->value !== 'admin') {
            abort(403, 'Unauthorized action.');
        }

        $validated = $request->validate([
            'user_ids' => 'required|array',
            'user_ids.*' => 'exists:users,id',
        ]);


        $previousUserIds = $task->assignees()->pluck('users.id')->toArray();
        Log::info('Previous User IDs:', $previousUserIds);


        // Sync users with pending status
        $syncData = [];
        foreach ($validated['user_ids'] as $userId) {
            $syncData[$userId] = ['status' => 'pending'];
        }

        $task->assignees()->sync($syncData);


  // Find newly assigned users (users that weren't previously assigned)
    $newUserIds = array_diff($validated['user_ids'], $previousUserIds);
    Log::info('New User IDs:', $newUserIds);

    if (!empty($newUserIds)) {
        // Get the newly assigned users
        $newUsers = \App\Models\User::whereIn('id', $newUserIds)->get();
  // Debug: Check if users found
        // dd([
        //     'new_users_count' => $newUsers->count(),
        //     'new_users' => $newUsers->toArray()
        // ]);
        // Send notification to each newly assigned user
        foreach ($newUsers as $user) {
            $user->notify(new TaskAssigned($task));


              // Check immediately after sending
        // dd([
        //     'notification_sent_to' => $user->email,
        //     'queue_connection' => config('queue.default'),
        //     'notifications_table' => \DB::table('notifications')
        //         ->where('notifiable_id', $user->id)
        //         ->orderBy('created_at', 'desc')
        //         ->first(),
        //     'jobs_table' => \DB::table('jobs')->count(),
        // ]);
        }
    }


        return redirect()->route('tasks.show', $task)
            ->with('success', 'Users assigned successfully');
    }

    /**
     * Show assigned tasks for current user.
     */
    public function myAssignedTasks()
    {
        $user = Auth::user();

        $tasks = $user->assignedTasks()
                     ->with(['user', 'assignees'])
                     ->orderBy('created_at', 'desc')
                     ->paginate(10);

        return view('tasks.assigned', compact('tasks'));
    }

    /**
     * Respond to a task assignment (accept/reject).
     */

    public function respondToTask(Request $request, Task $task)
{
    $validated = $request->validate([
        'status' => 'required|in:accepted,rejected',
    ]);

    $user = Auth::user();

    // Check if user is assigned to this task
    if (!$task->assignees->contains($user->id)) {
        abort(403, 'You are not assigned to this task');
    }

    // Update pivot status
    $task->assignees()->updateExistingPivot($user->id, [
        'status' => $validated['status']
    ]);

    // Send notification to task owner
    $taskOwner = $task->user; // Assuming task has 'user' relationship to owner

    if ($taskOwner) {
        $taskOwner->notify(new \App\Notifications\TaskResponseNotification(
            $task,
            $user,
            $validated['status']
        ));
    }

    $actionText = $validated['status'] === 'accepted' ? 'accepted' : 'rejected';

    return redirect()->back()
        ->with('success', "Task {$actionText} successfully");
}
    // public function respondToTask(Request $request, Task $task)
    // {
    //     $validated = $request->validate([
    //         'status' => 'required|in:accepted,rejected',
    //     ]);

    //     $user = Auth::user();

    //     // Check if user is assigned to this task
    //     if (!$task->assignees->contains($user->id)) {
    //         abort(403, 'You are not assigned to this task');
    //     }

    //     // Update pivot status
    //     $task->assignees()->updateExistingPivot($user->id, [
    //         'status' => $validated['status']
    //     ]);

    //     return redirect()->back()
    //         ->with('success', "Task {$validated['status']} successfully");
    // }
}
