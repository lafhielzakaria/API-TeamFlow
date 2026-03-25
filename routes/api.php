<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\RecurringTaskController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\WorkspaceController;
use Illuminate\Support\Facades\Route;

// Public auth routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login',    [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user',    [AuthController::class, 'user']);

    // Workspaces
    Route::get('/workspaces',  [WorkspaceController::class, 'index']);
    Route::post('/workspaces', [WorkspaceController::class, 'store']);

    // Projects
    Route::post('/workspaces/{workspace}/projects', [ProjectController::class, 'store']);
    Route::get('/projects/{project}',               [ProjectController::class, 'show']);
    Route::delete('/projects/{project}',            [ProjectController::class, 'destroy']);

    // Tasks
    Route::get('/projects/{project}/tasks',  [TaskController::class, 'index']);
    Route::post('/projects/{project}/tasks', [TaskController::class, 'store']);
    Route::put('/tasks/{task}',              [TaskController::class, 'update']);
    Route::post('/tasks/{task}/timer',       [TaskController::class, 'toggleTimer']);
    Route::get('/tasks/anomalies',           [TaskController::class, 'anomalies']);

    // Reports
    Route::get('/reports/workload', [ReportController::class, 'workload']);

    // Recurring tasks
    Route::post('/recurring-tasks', [RecurringTaskController::class, 'store']);
});
