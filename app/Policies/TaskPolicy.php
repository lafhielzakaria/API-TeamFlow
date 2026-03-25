<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

class TaskPolicy
{
    private function isMember(User $user, Task $task): bool
    {
        return $task->project->workspace->members()->where('user_id', $user->id)->exists();
    }

    public function view(User $user, Task $task): bool
    {
        return $this->isMember($user, $task);
    }

    public function create(User $user, \App\Models\Project $project): bool
    {
        return $project->workspace->members()->where('user_id', $user->id)->exists();
    }

    public function update(User $user, Task $task): bool
    {
        return $this->isMember($user, $task);
    }

    public function delete(User $user, Task $task): bool
    {
        return $this->isMember($user, $task);
    }
}
