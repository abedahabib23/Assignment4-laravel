<?php

namespace App\Http\Controllers\Api;

use App\Events\TaskCreated;
use App\Http\Controllers\Controller;
use App\Http\Requests\TaskFilterRequest;
use App\Http\Requests\TaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use App\Models\Tag;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;


class TaskController extends Controller
{
    use ApiResponse;

    /**
     * @OA\Get(
     *     path="/api/tasks",
     *     summary="Get a list of tasks",
     *     tags={"Tasks"},
     *     @OA\Parameter(
     *         name="search",
     *         in="query",
     *         description="Search term for title or description",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="is_completed",
     *         in="query",
     *         description="Filter by completion status (true/false)",
     *         @OA\Schema(type="boolean")
     *     ),
     *     @OA\Parameter(
     *         name="tags",
     *         in="query",
     *         description="Filter by tag IDs (comma-separated)",
     *         @OA\Schema(type="string", example="1,2,3")
     *     ),
     *     @OA\Parameter(
     *         name="sort_by",
     *         in="query",
     *         description="Column to sort by (e.g., created_at, title)",
     *         @OA\Schema(type="string")
     *     ),
     *     @OA\Parameter(
     *         name="sort_order",
     *         in="query",
     *         description="Sort order (asc or desc)",
     *         @OA\Schema(type="string", enum={"asc", "desc"}, default="desc")
     *     ),
     *     @OA\Parameter(
     *         name="per_page",
     *         in="query",
     *         description="Number of tasks per page for pagination",
     *         @OA\Schema(type="integer", default=10)
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="List of tasks retrieved successfully"
     *     ),
     *     security={{"sanctum": {}}}
     * )
    */

    public function index(TaskFilterRequest $request)
{
    // TaskResource exposes notes, tags and their counts, so load both relations explicitly.
    $tasksQuery = Task::query()->with(['tags', 'notes']);

    // Search, filter, sort
    $tasksQuery->search($request->search)
               ->completed($request->is_completed)
               ->withTags($request->validated('tags'))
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
  /**
     * @OA\Get(
     *     path="/api/tasks/{id}",
     *     summary="Get a specific task by ID",
     *     tags={"Tasks"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Task ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Task details retrieved successfully"
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Task not found"
     *     ),
     *     security={{"sanctum": {}}}
     * )
     */


    // 📌 Get single task
    public function show($id)
    {
        $task = Task::with(['notes', 'tags'])->findOrFail($id);
        return response()->json($task);
    }



    /**
     * @OA\Post(
     *     path="/api/tasks",
     *     summary="Create a new task",
     *     tags={"Tasks"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"title"},
     *             @OA\Property(property="title", type="string", example="My Task"),
     *             @OA\Property(property="description", type="string", example="Task details here"),
     *             @OA\Property(property="tags", type="array", @OA\Items(type="integer", example=1))
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Task created successfully"
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error"
     *     ),
     *     security={{"sanctum": {}}}
     * )
     */

    public function store(TaskRequest $request)
    {
        return DB::transaction(function () use ($request) {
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



     /**
     * @OA\Put(
     *     path="/api/tasks/{id}",
     *     summary="Update an existing task",
     *     tags={"Tasks"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Task ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="title", type="string", example="Updated Task"),
     *             @OA\Property(property="description", type="string", example="Updated details"),
     *             @OA\Property(property="tags", type="array", @OA\Items(type="integer", example=2))
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Task updated successfully"
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Task not found"
     *     ),
     *     security={{"sanctum": {}}}
     * )
     */
    public function update(TaskRequest $request, Task $task)
    {
        $task->update($request->validated());

        if ($request->has('tags')) {
            $task->tags()->sync($request->input('tags'));
        }

        return response()->json($task->load(['notes', 'tags']));
    }

   /**
     * @OA\Delete(
     *     path="/api/tasks/{id}",
     *     summary="Delete a task",
     *     tags={"Tasks"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Task ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Task deleted successfully"
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="Task not found"
     *     ),
     *     security={{"sanctum": {}}}
     * )
     */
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


 /**
     * @OA\Post(
     *     path="/api/tasks/{id}/assign",
     *     summary="Assign users to a task",
     *     tags={"Tasks"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Task ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"user_ids"},
     *             @OA\Property(property="user_ids", type="array", @OA\Items(type="integer"))
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Users assigned successfully"
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="Unauthorized"
     *     ),
     *     security={{"sanctum": {}}}
     * )
     */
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


/**
     * @OA\Post(
     *     path="/api/tasks/{id}/respond",
     *     summary="Respond to a task assignment",
     *     tags={"Tasks"},
     *     @OA\Parameter(
     *         name="id",
     *         in="path",
     *         required=true,
     *         description="Task ID",
     *         @OA\Schema(type="integer")
     *     ),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"status"},
     *             @OA\Property(property="status", type="string", enum={"accepted", "rejected"})
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Task response submitted successfully"
     *     ),
     *     @OA\Response(
     *         response=403,
     *         description="User not assigned to this task"
     *     ),
     *     security={{"sanctum": {}}}
     * )
     */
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
