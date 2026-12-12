<?php

namespace App\Models;

use App\Support\Percent;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectStage extends Model
{
    protected $fillable = [
        'project_id', 'stage_template_id', 'name', 'description', 'milestone_progress', 'mapped_project_status',
        'completion_criteria', 'is_terminal', 'responsible_user_id',
        'planned_start_date', 'planned_completion_date', 'actual_start_date', 'actual_completion_date',
        'progress', 'status', 'approval_status', 'approved_by', 'approved_at', 'health', 'blockers', 'required_resources', 'sort_order',
    ];

    public function risks(): HasMany
    {
        return $this->hasMany(ProjectRisk::class, 'project_stage_id');
    }

    protected $casts = [
        'planned_start_date' => 'date',
        'planned_completion_date' => 'date',
        'actual_start_date' => 'date',
        'actual_completion_date' => 'date',
        'approved_at' => 'datetime',
        'progress' => 'decimal:2',
        'milestone_progress' => 'integer',
        'completion_criteria' => 'array',
        'is_terminal' => 'boolean',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function stageTemplate(): BelongsTo
    {
        return $this->belongsTo(StageTemplate::class);
    }

    public function resolvesAsTerminal(): bool
    {
        if ($this->is_terminal) {
            return true;
        }

        return (int) $this->milestone_progress === 100;
    }

    public function responsibleUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'responsible_user_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    protected function progress(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => Percent::clamp($value ?? 0),
            set: fn ($value) => Percent::clamp($value ?? 0),
        );
    }

    protected function milestoneProgress(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => Percent::clampInt($value ?? 0) ?? 0,
            set: fn ($value) => Percent::clampInt($value ?? 0) ?? 0,
        );
    }
}