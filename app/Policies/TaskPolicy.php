<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    public function view(User $user, Task $task): bool
    {
        if (! $user->companies()->whereKey($task->company_id)->exists()) {
            return false;
        }

        if ($user->canManage('task', $task->company_id)) {
            return true;
        }

        return (int) $task->assigned_to === (int) $user->id;
    }

    public function update(User $user, Task $task): bool
    {
        if (! $user->companies()->whereKey($task->company_id)->exists()) {
            return false;
        }

        // Owner/Admin/Manager
        if ($user->canManage('task', $task->company_id)) {
            return true;
        }

        // Employee can update only assigned task.
        return (int) $task->assigned_to === (int) $user->id;
    }

    public function delete(User $user, Task $task): bool
    {
        if (! $user->companies()->whereKey($task->company_id)->exists()) {
            return false;
        }

        // Employees cannot delete tasks.
        return $user->canManage('task', $task->company_id);
    }
}