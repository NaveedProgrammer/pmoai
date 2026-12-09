<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Project;
use App\Models\ProjectRisk;
use App\Models\Task;

trait AuthorizesAccessibleProjects
{
    protected function ensureProjectAccess(int $projectId): void
    {
        if (! in_array($projectId, $this->accessibleProjectIds(), true)) {
            abort(403, 'You do not have access to this project.');
        }
    }

    protected function ensureTaskAccess(Task $task): void
    {
        $this->ensureProjectAccess((int) $task->project_id);
    }

    protected function ensureRiskAccess(ProjectRisk $risk): void
    {
        $this->ensureProjectAccess((int) $risk->project_id);
    }
}