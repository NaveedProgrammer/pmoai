<?php

namespace App\Services;

use App\Http\Controllers\AIAnalysisController;
use App\Models\ActivityLog;
use App\Models\Project;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;

class ActivityLogService
{
    public function __construct(private ProjectAiAnalysisScheduler $aiScheduler) {}

    public function log(?int $userId, string $action, ?Model $subject = null, ?string $description = null, array $properties = []): void
    {
        ActivityLog::create([
            'user_id' => $userId,
            'subject_type' => $subject ? $subject->getMorphClass() : null,
            'subject_id' => $subject?->getKey(),
            'action' => $action,
            'description' => $description,
            'properties' => $properties ?: null,
        ]);
    }

    public function logAndScheduleAi(
        ?int $userId,
        string $action,
        Project $project,
        ?Model $subject = null,
        ?string $description = null,
        array $properties = []
    ): void {
        $this->log($userId, $action, $subject ?? $project, $description, $properties);
        $this->aiScheduler->schedule($project, $action, $userId);
    }

    /**
     * Log the completion and refresh project health before the next page renders.
     */
    public function logAndRefreshHealth(
        ?int $userId,
        string $action,
        Project $project,
        ?Model $subject = null,
        ?string $description = null,
        array $properties = []
    ): string {
        $this->log($userId, $action, $subject ?? $project, $description, $properties);

        $project->refresh();
        try {
            if (app(AiProviderService::class)->hasApiKey()) {
                $result = app(AIAnalysisController::class)->executeProjectActivityAnalysis($project, $action, $userId);
                if ($result['success'] ?? false) {
                    if ($action === 'risk_resolved') {
                        return app(ProjectHealthService::class)->syncFromDelivery($project->fresh());
                    }

                    return $project->fresh()->effectiveHealth();
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Health refresh failed', ['project_id' => $project->id, 'message' => $e->getMessage()]);
        }

        return app(ProjectHealthService::class)->syncFromDelivery($project->fresh());
    }
}