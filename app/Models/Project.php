<?php

namespace App\Models;

use App\Support\Percent;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'project_code', 'name', 'description', 'features', 'portfolio_id', 'project_manager_id',
        'client_name', 'start_date', 'planned_completion_date', 'actual_completion_date',
        'estimated_budget', 'actual_cost', 'progress', 'manual_progress', 'current_stage', 'current_project_stage_id',
        'business_importance', 'status', 'project_health', 'notes', 'last_project_update',
        'ai_analysis_pending',
    ];

    protected $casts = [
        'start_date' => 'date',
        'planned_completion_date' => 'date',
        'actual_completion_date' => 'date',
        'estimated_budget' => 'decimal:2',
        'actual_cost' => 'decimal:2',
        'progress' => 'decimal:2',
        'manual_progress' => 'boolean',
        'last_project_update' => 'datetime',
        'ai_analysis_pending' => 'boolean',
    ];

    public function portfolio(): BelongsTo
    {
        return $this->belongsTo(Portfolio::class);
    }

    public function projectManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'project_manager_id');
    }

    public function stages(): HasMany
    {
        return $this->hasMany(ProjectStage::class)->orderBy('sort_order');
    }

    public function currentProjectStage(): BelongsTo
    {
        return $this->belongsTo(ProjectStage::class, 'current_project_stage_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(ProjectMember::class);
    }

    public function teamMembers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_members')->withPivot('role')->withTimestamps();
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(ProjectExpense::class);
    }

    public function budgetHistory(): HasMany
    {
        return $this->hasMany(ProjectBudgetHistory::class);
    }

    public function risks(): HasMany
    {
        return $this->hasMany(ProjectRisk::class);
    }

    public function outgoingDependencies(): HasMany
    {
        return $this->hasMany(ProjectDependency::class, 'source_project_id');
    }

    public function incomingDependencies(): HasMany
    {
        return $this->hasMany(ProjectDependency::class, 'dependent_project_id');
    }

    public function resourceAllocations(): HasMany
    {
        return $this->hasMany(ResourceAllocation::class);
    }

    public function aiAnalyses(): HasMany
    {
        return $this->hasMany(AiProjectAnalysis::class);
    }

    public function latestAiAnalysis()
    {
        return $this->hasOne(AiProjectAnalysis::class)->latestOfMany();
    }

    public function isActive(): bool
    {
        return ! in_array($this->status, ['Completed', 'Cancelled'], true);
    }

    public function budgetUtilization(): float
    {
        if ((float) $this->estimated_budget <= 0) {
            return 0;
        }

        return round(((float) $this->actual_cost / (float) $this->estimated_budget) * 100, 2);
    }

    public function isOverPlannedBudget(): bool
    {
        return (float) $this->estimated_budget > 0 && $this->budgetUtilization() >= 100;
    }

    /** Health for display — Critical when spend is at or above plan. */
    public function effectiveHealth(): string
    {
        return app(\App\Services\ProjectHealthService::class)->displayHealth($this);
    }

    public function remainingBudget(): float
    {
        return (float) $this->estimated_budget - (float) $this->actual_cost;
    }

    public function userCanAccess(User $user): bool
    {
        if ($user->isAdministrator()) {
            return true;
        }
        if ($user->isProjectManager() && (int) $this->project_manager_id === (int) $user->id) {
            return true;
        }

        return $this->members()->where('user_id', $user->id)->exists();
    }

    protected function progress(): Attribute
    {
        return Attribute::make(
            get: fn ($value) => Percent::clamp($value ?? 0),
            set: fn ($value) => Percent::clamp($value ?? 0),
        );
    }
}