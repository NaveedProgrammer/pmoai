<?php

namespace App\Services;

use App\Models\Project;
use App\Support\PmoConstants;

class ProjectHealthService
{
    /**
     * When spend exceeds plan (100%+ of estimated budget), health must be Critical.
     */
    public function syncBudgetHealth(Project $project): void
    {
        $project->refresh();

        if ((float) $project->estimated_budget <= 0) {
            return;
        }

        if ($project->budgetUtilization() >= 100 && $project->project_health !== 'Critical') {
            $project->update(['project_health' => 'Critical']);
        }
    }

    public function healthForBudgetUtilization(float $utilPercent): ?string
    {
        if ($utilPercent >= 100) {
            return 'Critical';
        }

        return null;
    }

    /**
     * Health label for UI — budget overrun wins over stored AI health.
     */
    public function displayHealth(Project $project): string
    {
        $override = $this->healthForBudgetUtilization($project->budgetUtilization());
        if ($override !== null) {
            return $override;
        }

        $stored = $project->project_health;

        return in_array($stored, PmoConstants::PROJECT_HEALTH, true)
            ? $stored
            : 'Insufficient Data';
    }

}