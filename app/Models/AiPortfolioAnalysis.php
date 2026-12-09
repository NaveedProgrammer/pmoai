<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiPortfolioAnalysis extends Model
{
    protected $fillable = [
        'ai_analysis_run_id', 'portfolio_id', 'executive_summary', 'portfolio_health',
        'top_priority_project_id', 'major_risks', 'recommended_actions', 'full_response',
    ];

    protected $casts = [
        'major_risks' => 'array',
        'recommended_actions' => 'array',
        'full_response' => 'array',
    ];

    public function run(): BelongsTo
    {
        return $this->belongsTo(AiAnalysisRun::class, 'ai_analysis_run_id');
    }

    public function portfolio(): BelongsTo
    {
        return $this->belongsTo(Portfolio::class);
    }
}