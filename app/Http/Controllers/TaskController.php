<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class TaskController extends Controller
{
    public function index(Request $request, Project $project): JsonResponse
    {
        $this->authorize('view', $project);

        $tasks = $project->tasks()
            ->when($request->status,   fn ($q) => $q->where('status', $request->status))
            ->when($request->priority, fn ($q) => $q->where('priority', $request->priority))
            ->with('assignee')
            ->get();

        return response()->json($tasks);
    }

    public function store(Request $request, Project $project): JsonResponse
    {
        $this->authorize('view', $project);

        $data = $request->validate([
            'title'       => 'required|string|max:191',
            'description' => 'nullable|string',
            'priority'    => 'in:low,medium,high',
            'deadline'    => 'nullable|date',
            'assignee_id' => 'nullable|exists:users,id',
        ]);

        $task = $project->tasks()->create([
            ...$data,
            'created_by'             => $request->user()->id,
            'last_status_changed_at' => now(),
        ]);

        return response()->json($task->load('assignee'), 201);
    }

    public function update(Request $request, Task $task): JsonResponse
    {
        $this->authorize('update', $task);

        $data = $request->validate([
            'title'       => 'sometimes|string|max:191',
            'description' => 'nullable|string',
            'status'      => 'sometimes|in:todo,in_progress,done',
            'priority'    => 'sometimes|in:low,medium,high',
            'deadline'    => 'nullable|date',
            'assignee_id' => 'nullable|exists:users,id',
        ]);

        if (isset($data['status']) && $data['status'] !== $task->status) {
            $data['last_status_changed_at'] = now();
        }

        $task->update($data);

        return response()->json($task->load('assignee'));
    }

    public function toggleTimer(Request $request, Task $task): JsonResponse
    {
        $this->authorize('update', $task);

        $active = $task->activeTimer;

        if ($active) {
            $stopped = now();
            $active->update([
                'stopped_at'       => $stopped,
                'duration_seconds' => $stopped->diffInSeconds($active->started_at),
            ]);

            return response()->json(['message' => 'Timer stopped.', 'timer' => $active]);
        }

        $timer = $task->timers()->create([
            'user_id'    => $request->user()->id,
            'started_at' => now(),
        ]);

        return response()->json(['message' => 'Timer started.', 'timer' => $timer], 201);
    }

    public function anomalies(Request $request): JsonResponse
    {
        $workspaceIds = $request->user()->workspaces()->pluck('workspaces.id');

        $stagnant = Task::whereHas('project.workspace', fn ($q) => $q->whereIn('workspaces.id', $workspaceIds))
            ->where('status', '!=', 'done')
            ->where(function ($q) {
                $q->where('last_status_changed_at', '<=', Carbon::now()->subDays(3))
                  ->orWhereNull('last_status_changed_at');
            })
            ->with('project', 'assignee')
            ->get();

        return response()->json($stagnant);
    }
}
