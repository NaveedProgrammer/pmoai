<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Project;
use Illuminate\Database\Eloquent\Model;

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
}