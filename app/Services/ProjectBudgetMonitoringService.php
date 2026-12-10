<?php

namespace App\Services;

use App\Models\AiProjectAnalysis;
use App\Models\Project;
use App\Support\PmoConstants;

class ProjectBudgetMonitoringService
{
    public function __construct(private NotificationService $notifications) {}

    /**
     * @param  array<string, mixed>  $aiData
     * @return array<string, mixed>
     */
    public function buildBudgetSnapshot(Project $project, array $aiData = []): array
    {
        $approved = (float) $project->estimated_budget;
        $actual = (float) $project->actual_cost;
        $remaining = $approved - $actual;
        $overrun = $actual > $approved && $approved > 0 ? $actual - $approved : max(0, $actual - $approved);

        $monitoring = is_array($aiData['budget_monitoring'] ?? null) ? $aiData['budget_monitoring'] : [];

        $recommendation = $this->normalizeRecommendation(
            (string) ($monitoring['recommendation'] ?? $aiData['budget_recommendation'] ?? '')
        );
        $reason = trim((string) ($monitoring['reason'] ?? $aiData['budget_recommendation_reason'] ?? ''));

        if ($recommendation === null && $approved > 0 && $actual > $approved) {
            $recommendation = 'On Hold';
            $reason = $reason !== '' ? $reason : 'Actual expenses exceed the approved budget.';
        } elseif ($recommendation === null && $approved > 0 && $actual >= $approved * 0.95) {
            $recommendation = 'Continue Monitoring';
            $reason = $reason !== '' ? $reason : 'Spend is approaching the approved budget limit.';
        }

        return [
            'budget_approved' => round($approved, 2),
            'budget_actual' => round($actual, 2),
            'budget_remaining' => round($remaining, 2),
            'budget_overrun' => round($overrun, 2),
            'budget_recommendation' => $recommendation,
            'budget_recommendation_reason' => $reason,
        ];
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    public function applyToAnalysis(AiProjectAnalysis $analysis, array $snapshot): void
    {
        $analysis->update([
            'budget_approved' => $snapshot['budget_approved'],
            'budget_actual' => $snapshot['budget_actual'],
            'budget_remaining' => $snapshot['budget_remaining'],
            'budget_overrun' => $snapshot['budget_overrun'],
            'budget_recommendation' => $snapshot['budget_recommendation'],
            'budget_recommendation_reason' => $snapshot['budget_recommendation_reason'],
        ]);
    }

    public function notifyIfNeeded(Project $project, array $snapshot): void
    {
        if (! $project->isActive()) {
            return;
        }

        $rec = (string) ($snapshot['budget_recommendation'] ?? '');
        if (! in_array($rec, ['On Hold', 'Cancelled'], true)) {
            return;
        }

        $reason = (string) ($snapshot['budget_recommendation_reason'] ?: 'Budget constraints detected.');
        $message = 'Your project has exceeded the approved budget. Therefore, the project is recommended to be placed on hold due to budget constraints.';
        if ($rec === 'Cancelled') {
            $message = 'Your project has exceeded the approved budget. AI recommends reviewing cancellation or scope reduction.';
        }

        $this->notifications->notifyProjectStakeholders($project, [
            'project_id' => $project->id,
            'type' => 'Budget AI',
            'severity' => 'High',
            'title' => $project->name.' — budget overrun',
            'message' => $message.' '.$reason,
            'current_stage' => $project->current_stage,
            'recommended_action' => 'Review approved budget ('
                .number_format((float) $snapshot['budget_approved'], 0)
                .'), actual expenses ('
                .number_format((float) $snapshot['budget_actual'], 0)
                .'), and AI recommendation: '.$rec.'.',
            'dedupe_key' => 'budget_ai_'.$project->id.'_'.$rec,
        ]);
    }

    protected function normalizeRecommendation(string $raw): ?string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return null;
        }

        foreach (['On Hold', 'Cancelled', 'Continue Monitoring', 'Continue'] as $option) {
            if (strcasecmp($raw, $option) === 0) {
                return $option === 'Continue' ? 'Continue Monitoring' : $option;
            }
        }

        if (stripos($raw, 'cancel') !== false) {
            return 'Cancelled';
        }
        if (stripos($raw, 'hold') !== false) {
            return 'On Hold';
        }

        return in_array($raw, PmoConstants::PROJECT_STATUSES, true) ? $raw : 'Continue Monitoring';
    }
}