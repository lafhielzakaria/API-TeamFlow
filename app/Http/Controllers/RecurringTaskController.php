<?php

namespace App\Http\Controllers;

use App\Models\RecurringTask;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class RecurringTaskController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'title'       => 'required|string|max:191',
            'description' => 'nullable|string',
            'priority'    => 'in:low,medium,high',
            'project_id'  => 'required|exists:projects,id',
            'assignee_id' => 'nullable|exists:users,id',
            'frequency'   => 'in:daily,weekly,monthly',
        ]);

        $project = \App\Models\Project::findOrFail($data['project_id']);
        $this->authorize('view', $project);

        $recurring = RecurringTask::create([
            ...$data,
            'created_by'  => $request->user()->id,
            'next_run_at' => Carbon::now()->addWeek(),
        ]);

        return response()->json($recurring->load('assignee', 'project'), 201);
    }
}
