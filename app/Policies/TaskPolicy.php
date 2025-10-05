<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class TaskPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
         return in_array($user->role->value, ['admin', 'teacher']);
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Task $task): bool
    {
        if ($user->role->value === 'admin') return true;
        if ($user->role->value === 'teacher') return $task->user_id === $user->id;

        return false;
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return in_array($user->role->value, ['admin', 'teacher']);
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Task $task): bool
    {
        if ($user->role->value === 'admin') return true;
        if ($user->role->value === 'teacher') return $task->user_id === $user->id;

        return false;
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Task $task): bool
    {
        return $user->role === 'admin';
    }

    /**
     * Determine whether the user can restore the model.
     */
   /**
     * Determine if the user can restore the task.
     */
    public function restore(User $user, Task $task): bool
    {
        // Only admin can restore
        return $user->role === 'admin';
    }

    /**
     * Determine if the user can permanently delete the task.
     */
    public function forceDelete(User $user, Task $task): bool
    {
        // Only admin can force delete
        return $user->role === 'admin';
    }

    /**
     * Determine if the user can toggle task status.
     */
    public function toggleStatus(User $user, Task $task): bool
    {
        // Same as update permission
        return $this->update($user, $task);
    }

    /**
     * Determine if the user can assign users to the task.
     */
    public function assignUsers(User $user, Task $task): bool
    {
        // Admin can assign users to any task
        if ($user->role === 'admin') {
            return true;
        }

        // Teachers can only assign users to their own tasks
        if ($user->role === 'teacher') {
            return $task->user_id === $user->id;
        }

        return false;
    }

    /**
     * Determine if the user can respond to a task assignment.
     */
    public function respondToAssignment(User $user, Task $task): bool
    {
        // User must be assigned to the task
        return $task->assignees->contains($user->id);
    }
}
