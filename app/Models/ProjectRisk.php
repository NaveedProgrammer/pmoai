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
    ];

    protected $casts = [
        'identified_date' => 'date',
        'target_resolution_date' => 'date',
        'ai_suggested' => 'boolean',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(ProjectStage::class, 'project_stage_id');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['Open', 'In Progress'], true);
    }
}