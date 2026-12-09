<?php

namespace App\Services;

use App\Jobs\RunProjectAiAnalysisJob;
use App\Models\Project;
use Illuminate\Support\Facades\Cache;

class ProjectAiAnalysisScheduler
{
    public function __construct(
        private GroqRateLimitService $groqRateLimit,
        private AiProviderService $aiProvider,
    ) {}

    public function schedule(Project $project, string $trigger, ?int $userId = null): void
    {
        if (! $project->isActive()) {
            return;
        }

        if ($this->aiProvider->usesGroqLimits() && $this->groqRateLimit->isBlocked()) {
            $project->update(['ai_analysis_pending' => false]);

            return;
        }

        if (! filter_var(config('services.groq.auto_analysis', true), FILTER_VALIDATE_BOOL)) {
            $project->update(['ai_analysis_pending' => true]);

            return;
        }

        $project->update([
            'ai_analysis_pending' => true,
            'last_project_update' => now(),
        ]);

        $debounce = max(15, (int) config('services.groq.analysis_debounce', 45));

        Cache::put('pmo_ai_trigger:'.$project->id, [
            'trigger' => $trigger,
            'user_id' => $userId,
        ], now()->addMinutes(15));

        $dispatchKey = 'pmo_ai_dispatch_lock:'.$project->id;
        if (Cache::has($dispatchKey)) {
            return;
        }

        Cache::put($dispatchKey, true, now()->addSeconds($debounce + 30));

        $pending = RunProjectAiAnalysisJob::dispatch($project->id)
            ->delay(now()->addSeconds($debounce));

        if (config('queue.default') === 'sync') {
            $pending->afterResponse();
        }
    }
}