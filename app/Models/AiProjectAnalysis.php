<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiProjectAnalysis extends Model
{
    protected $fillable = [
        'ai_analysis_run_id', 'project_id', 'priority_rank', 'previous_priority_rank',
        'priority_score', 'priority_score_breakdown', 'project_health', 'risk_level',
        'confidence', 'analysis', 'temporal_insights', 'change_trigger', 'changes_detected',
        'priority_reason', 'stage_analysis', 'costing_analysis',
        'budget_recommendation', 'budget_recommendation_reason',
        'budget_approved', 'budget_actual', 'budget_remaining', 'budget_overrun',
        'resource_analysis', 'dependency_analysis', 'recommended_actions',
        'missing_information', 'requires_attention',
    ];

    protected $casts = [
        'priority_score' => 'decimal:2',
        'budget_approved' => 'decimal:2',
        'budget_actual' => 'decimal:2',
        'budget_remaining' => 'decimal:2',
        'budget_overrun' => 'decimal:2',
        'priority_score_breakdown' => 'array',
        'temporal_insights' => 'array',
        'changes_detected' => 'array',
        'recommended_actions' => 'array',
        'missing_information' => 'array',
        'requires_attention' => 'boolean',
    ];

    public function run(): BelongsTo
    {
        return $this->belongsTo(AiAnalysisRun::class, 'ai_analysis_run_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}