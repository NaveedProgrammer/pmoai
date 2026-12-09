<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AiAnalysisRun extends Model
{
    protected $fillable = [
        'scope_type', 'scope_id', 'status', 'trigger', 'request_payload',
        'response_payload', 'error_message', 'projects_analyzed', 'initiated_by',
        'started_at', 'completed_at',
    ];

    protected $casts = [
        'request_payload' => 'array',
        'response_payload' => 'array',
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function initiator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by');
    }

    public function projectAnalyses(): HasMany
    {
        return $this->hasMany(AiProjectAnalysis::class);
    }

    public function portfolioAnalysis(): HasOne
    {
        return $this->hasOne(AiPortfolioAnalysis::class);
    }

    public static function isRunning(): bool
    {
        return static::where('status', 'analyzing')->exists();
    }
}