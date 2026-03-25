<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function workload(Request $request): JsonResponse
    {
        $workspaceIds = $request->user()->workspaces()->pluck('workspaces.id');

        $members = User::whereHas('workspaces', fn ($q) => $q->whereIn('workspaces.id', $workspaceIds))
            ->withCount([
                'tasks as total_tasks' => fn ($q) => $q->whereHas(
                    'project.workspace', fn ($q) => $q->whereIn('workspaces.id', $workspaceIds)
                ),
                'tasks as open_tasks' => fn ($q) => $q->whereIn('status', ['todo', 'in_progress'])
                    ->whereHas('project.workspace', fn ($q) => $q->whereIn('workspaces.id', $workspaceIds)),
            ])
            ->get(['id', 'name', 'email']);

        $avg = $members->avg('open_tasks');

        $result = $members->map(fn ($m) => [
            'user'        => ['id' => $m->id, 'name' => $m->name, 'email' => $m->email],
            'total_tasks' => $m->total_tasks,
            'open_tasks'  => $m->open_tasks,
            'overloaded'  => $m->open_tasks > ($avg * 1.5),
        ]);

        return response()->json(['average_open_tasks' => round($avg, 2), 'members' => $result]);
    }
}
