<?php

namespace App\Jobs;

use App\Http\Controllers\AIAnalysisController;
use App\Models\Project;
use App\Services\GroqRateLimitService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class RunProjectAiAnalysisJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 120;

    public function __construct(public int $projectId) {}

    public function handle(AIAnalysisController $ai, GroqRateLimitService $groqRateLimit): void
    {
        Cache::forget('pmo_ai_dispatch_lock:'.$this->projectId);

        if ($groqRateLimit->isBlocked()) {
            Project::where('id', $this->projectId)->update(['ai_analysis_pending' => false]);

            return;
        }

        $meta = Cache::get('pmo_ai_trigger:'.$this->projectId, []);
        $trigger = $meta['trigger'] ?? 'activity';
        $userId = isset($meta['user_id']) ? (int) $meta['user_id'] : null;

        $project = Project::find($this->projectId);
        if (! $project || ! $project->isActive()) {
            return;
        }

        if (! config('services.groq.api_key')) {
            Log::info('Project AI refresh skipped: no GROQ_API_KEY', ['project_id' => $this->projectId]);

            return;
        }

        if (\App\Models\AiAnalysisRun::where('status', 'analyzing')
            ->where('scope_type', 'project')
            ->where('scope_id', $this->projectId)
            ->exists()) {
            return;
        }

        $result = $ai->executeProjectActivityAnalysis($project, $trigger, $userId);

        if (! ($result['success'] ?? false)) {
            Log::warning('Project AI refresh failed', [
                'project_id' => $this->projectId,
                'message' => $result['message'] ?? 'unknown',
            ]);
        }
    }
}