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
     * Health after a task is completed or a risk is resolved, when AI did not return a new label.
     */
    public function suggestedHealth(Project $project): string
    {
        if ((float) $project->estimated_budget > 0 && $project->budgetUtilization() >= 100) {
            return 'Critical';
        }

        if (! $project->isActive()) {
            return 'On Track';
        }

        $tasks = $project->relationLoaded('tasks') ? $project->tasks : $project->tasks()->get();
        $risks = $project->relationLoaded('risks') ? $project->risks : $project->risks()->get();
        $openRisks = $risks->filter(fn ($risk) => in_array($risk->status, ['Open', 'In Progress'], true));
        $blockedTasks = $tasks->where('status', 'Blocked')->count();
        $overdue = $project->planned_completion_date && $project->planned_completion_date->isPast();

        if ($openRisks->where('severity', 'Critical')->isNotEmpty()) {
            return 'Critical';
        }

        if ($openRisks->whereIn('severity', ['High', 'Critical'])->isNotEmpty()) {
            return 'At Risk';
        }

        if ($blockedTasks > 0 || $openRisks->isNotEmpty() || $overdue) {
            return 'Needs Attention';
        }

        return 'On Track';
    }

    public function syncFromDelivery(Project $project): string
    {
        $health = $this->suggestedHealth($project);
        if ($project->project_health !== $health) {
            $project->update([
                'project_health' => $health,
                'ai_analysis_pending' => false,
            ]);
        }

        $this->syncBudgetHealth($project->fresh());

        $fresh = $project->fresh();
        $display = $fresh->effectiveHealth();
        $latest = $fresh->latestAiAnalysis;
        if ($latest && $latest->project_health !== $display) {
            $latest->update(['project_health' => $display]);
        }

        return $display;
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