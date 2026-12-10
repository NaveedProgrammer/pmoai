<?php

namespace App\Services;

use App\Models\Project;

class ProjectProgressService
{
    public function __construct(
        private ProjectPhaseService $phases,
        private ProjectHealthService $health,
    ) {}

    public function recalculate(Project $project): void
    {
        $project = $project->fresh(['stages', 'tasks', 'risks']);
        $this->phases->syncProjectPhases($project);
        $this->health->syncAllStageHealth($project->fresh(['stages', 'tasks', 'risks']));

        if ($project->manual_progress) {
            return;
        }

        $this->phases->syncProjectProgressFromCurrentStage($project->fresh(['stages', 'tasks']));
        $this->phases->syncProjectStatusFromCurrentStage($project->fresh(['stages', 'tasks']));

        $this->phases->finalizeProjectIfDeliveryComplete($project->fresh(['stages', 'tasks']));
    }

    public function markAnalysisPending(Project $project): void
    {
        $project->update(['ai_analysis_pending' => true]);
    }
}