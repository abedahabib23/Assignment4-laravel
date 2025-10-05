<?php

namespace App\Http\Controllers\Api;

use App\Events\TaskCreated;
use App\Http\Controllers\Controller;
use App\Http\Requests\TaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use App\Models\Tag;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * @OA\Get(
 *     path="/api/tasks",
 *     summary="Get list of tasks",
 *     tags={"Tasks"},
 *     @OA\Response(
 *         response=200,
 *         description="Successful operation"
 *     )
 * )
 *
 * @OA\Post(
 *     path="/api/tasks",
 *     summary="Create a new task",
 *     tags={"Tasks"},
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             required={"title"},
 *             @OA\Property(property="title", type="string", example="My Task"),
 *             @OA\Property(property="description", type="string", example="Task details here")
 *         )
 *     ),
 *     @OA\Response(
 *         response=201,
 *         description="Task created"
 *     )
 * )
 */
class TaskController extends Controller
{
    use ApiResponse;

    // 📌 Get all tasks
    // public function index(Request $request)
    // {
    //     $tasks = Task::search($request->search)
    //         ->completed($request->is_completed)
    //         ->withTags($request->tags)
    //         ->sortByColumn($request->sort_by, $request->sort_order ?? 'desc')
    //         ->paginate($request->per_page ?? 10);

    //     return $this->successResponse([
    //         'data' => TaskResource::collection($tasks),
    //         'meta' => [
    //             'current_page' => $tasks->currentPage(),
    //             'per_page' => $tasks->perPage(),
    //             'total' => $tasks->total(),
    //             'last_page' => $tasks->lastPage(),
    //         ]
    //     ], 'Tasks retrieved successfully');
    // }

    public function index(Request $request)
{
    $tasksQuery = Task::query();

    // Search, filter, sort
    $tasksQuery->search($request->search)
               ->completed($request->is_completed)
               ->withTags($request->tags)
               ->sortByColumn($request->sort_by, $request->sort_order ?? 'desc');

    // Filter by user_id if provided (teacher)
    if ($request->filled('user_id')) {
        $tasksQuery->where('user_id', $request->user_id);
    }

    $tasks = $tasksQuery->paginate($request->per_page ?? 10);

    return $this->successResponse([
        'data' => TaskResource::collection($tasks),
        'meta' => [
            'current_page' => $tasks->currentPage(),
            'per_page' => $tasks->perPage(),
            'total' => $tasks->total(),
            'last_page' => $tasks->lastPage(),
        ]
    ], 'Tasks retrieved successfully');
}



    // 📌 Get single task
    public function show($id)
    {
        $task = Task::with(['notes', 'tags'])->findOrFail($id);
        return response()->json($task);
    }

    public function store(TaskRequest $request)
    {
        DB::transaction(function () use ($request) {
            $task = Task::create([
                ...$request->validated(),
                'user_id' => auth()->id(),
            ]);

            if ($request->has('tags')) {
                $task->tags()->sync($request->input('tags'));
            }

            event(new TaskCreated($task));

            // return response()->json($task->load(['notes', 'tags']), 201);
            return response()->json([
                'id' => $task->id,
                'title' => $task->title,
                'tags' => $task->tags->pluck('name'),
            ], 201);
        });
    }


    // 📌 Update existing task
    public function update(TaskRequest $request, Task $task)
    {
        $task->update($request->validated());

        if ($request->has('tags')) {
            $task->tags()->sync($request->input('tags'));
        }

        return response()->json($task->load(['notes', 'tags']));
    }

    // 📌 Delete task
    public function destroy(Task $task)
    {
        $task->delete();
        return response()->json(['message' => 'Task deleted successfully']);
    }




    // Restore Task
    public function restore($id)
    {
        $task = Task::withTrashed()->find($id);

        if (!$task) {
            return $this->errorResponse('Task not found', 404);
        }

        $task->restore();

        return $this->successResponse(new TaskResource($task), 'Task restored successfully');
    }

    // Force Delete Task
    public function forceDelete($id)
    {
        $task = Task::withTrashed()->find($id);

        if (!$task) {
            return $this->errorResponse('Task not found', 404);
        }

        $task->forceDelete();

        return $this->successResponse(null, 'Task permanently deleted');
    }



    public function assignUsers(Request $request, Task $task)
    {

        if ($task->user_id !== auth()->id()) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'user_ids' => 'required|array',
            'user_ids.*' => 'exists:users,id',
        ]);

        $task->assignees()->syncWithoutDetaching($validated['user_ids']);


        return response()->json([
            'message' => 'Users assigned successfully',
            'assignees' => $task->assignees,
        ]);
    }


    public function respondToTask(Request $request, Task $task)
    {
        $request->validate([
            'status' => 'required|in:accepted,rejected',
        ]);

        $user = auth()->user();

        if (! $task->assignees->contains($user->id)) {
            return response()->json(['error' => 'You are not assigned to this task'], 403);
        }

        $task->assignees()->updateExistingPivot($user->id, [
            'status' => $request->status
        ]);

        return response()->json(['message' => "Task {$request->status} successfully"]);
    }
}
