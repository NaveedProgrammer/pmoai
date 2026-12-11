<?php

namespace App\Models;

use App\Support\Percent;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Task extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'task_code', 'project_id', 'project_stage_id', 'title', 'description',
        'assigned_user_id', 'priority', 'start_date', 'due_date',
        'estimated_hours', 'actual_hours', 'weight', 'progress', 'status', 'blocker_reason',
        'approval_status', 'approval_previous_status', 'completion_requested_by',
        'completion_requested_at', 'approved_by', 'approved_at', 'approval_note',
    ];

    protected $casts = [
        'start_date' => 'date',
        'due_date' => 'date',
        'estimated_hours' => 'decimal:2',
        'actual_hours' => 'decimal:2',
        'weight' => 'decimal:2',
        'progress' => 'decimal:2',
        'completion_requested_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(ProjectStage::class, 'project_stage_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }

    public function completionRequester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completion_requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isPendingApproval(): bool
    {
        return $this->approval_status === 'pending' || $this->status === 'In Review';
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TaskComment::class);
    }

    public function dependencies(): HasMany
    {
        return $this->hasMany(TaskDependency::class);
    }

    public function isOverdue(): bool
    {
        return $this->due_date && $this->due_date->isPast() && $this->status !== 'Completed';
    }

    protected function progress(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => Percent::clamp($value ?? 0),
            set: fn ($value) => Percent::clamp($value ?? 0),
        );
    }
}