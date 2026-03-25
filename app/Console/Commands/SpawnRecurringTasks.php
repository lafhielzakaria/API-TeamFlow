<?php

namespace App\Console\Commands;

use App\Models\RecurringTask;
use App\Models\Task;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class SpawnRecurringTasks extends Command
{
    protected $signature   = 'tasks:spawn-recurring';
    protected $description = 'Create task instances from due recurring task templates';

    public function handle(): void
    {
        $due = RecurringTask::where('next_run_at', '<=', now())->get();

        foreach ($due as $recurring) {
            Task::create([
                'title'                  => $recurring->title,
                'description'            => $recurring->description,
                'priority'               => $recurring->priority,
                'project_id'             => $recurring->project_id,
                'assignee_id'            => $recurring->assignee_id,
                'created_by'             => $recurring->created_by,
                'is_recurring'           => true,
                'last_status_changed_at' => now(),
            ]);

            $next = match ($recurring->frequency) {
                'daily'   => Carbon::now()->addDay(),
                'monthly' => Carbon::now()->addMonth(),
                default   => Carbon::now()->addWeek(),
            };

            $recurring->update(['next_run_at' => $next]);
        }

        $this->info("Spawned {$due->count()} recurring task(s).");
    }
}
