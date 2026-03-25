<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Task extends Model
{
    protected $fillable = [
        'title', 'description', 'status', 'priority',
        'deadline', 'project_id', 'assignee_id', 'created_by',
        'is_recurring', 'last_status_changed_at',
    ];

    protected $casts = [
        'deadline' => 'datetime',
        'last_status_changed_at' => 'datetime',
        'is_recurring' => 'boolean',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function timers(): HasMany
    {
        return $this->hasMany(TaskTimer::class);
    }

    public function activeTimer(): HasOne
    {
        return $this->hasOne(TaskTimer::class)->whereNull('stopped_at');
    }
}
