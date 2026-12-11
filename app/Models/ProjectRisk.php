<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ProjectRisk extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'risk_code', 'project_id', 'task_id', 'project_stage_id', 'title', 'description',
        'type', 'severity', 'probability', 'impact', 'responsible_user_id',
        'identified_date', 'target_resolution_date', 'mitigation_action', 'status', 'ai_suggested',
        'approval_status', 'approval_previous_status', 'completion_requested_by',
        'completion_requested_at', 'approved_by', 'approved_at', 'approval_note',
    ];

    protected $casts = [
        'identified_date' => 'date',
        'target_resolution_date' => 'date',
        'ai_suggested' => 'boolean',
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

    public function completionRequester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completion_requested_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['Open', 'In Progress', 'Pending Approval'], true);
    }

    public function isPendingApproval(): bool
    {
        return $this->approval_status === 'pending' || $this->status === 'Pending Approval';
    }
}