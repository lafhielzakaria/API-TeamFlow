<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\Workspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProjectController extends Controller
{
    public function store(Request $request, Workspace $workspace): JsonResponse
    {
        $this->authorize('view', $workspace);

        $data = $request->validate([
            'name'        => 'required|string|max:191',
            'description' => 'nullable|string',
        ]);

        $project = $workspace->projects()->create([
            ...$data,
            'admin_id' => $request->user()->id,
        ]);

        return response()->json($project->load('admin'), 201);
    }

    public function show(Project $project): JsonResponse
    {
        $this->authorize('view', $project);

        $project->load('admin', 'workspace');

        $stats = [
            'total'       => $project->tasks()->count(),
            'todo'        => $project->tasks()->where('status', 'todo')->count(),
            'in_progress' => $project->tasks()->where('status', 'in_progress')->count(),
            'done'        => $project->tasks()->where('status', 'done')->count(),
        ];

        return response()->json(['project' => $project, 'stats' => $stats]);
    }

    public function destroy(Project $project): JsonResponse
    {
        $this->authorize('delete', $project);

        $project->delete();

        return response()->json(['message' => 'Project deleted.']);
    }
}
