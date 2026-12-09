<?php

namespace App\Services;

use App\Models\Project;
use App\Models\ProjectRisk;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AiDashboardSummaryService
{
    public function __construct(private ProjectPhaseService $phases) {}

    /**
     * @param  Collection<int, \App\Models\AiProjectAnalysis>  $rankings
     * @param  Collection<int, Project>  $projects
     * @return array<string, mixed>
     */
    public function build(Collection $projects, Collection $rankings, $portfolioAnalysis, $lastRun): array
    {
        $active = $projects->filter(fn (Project $p) => $p->isActive());
        $projectIds = $active->pluck('id')->all();

        $topRank = $rankings->first();
        $topProject = $topRank?->project;

        $attention = $rankings->filter(fn ($r) => $r->requires_attention || in_array($r->risk_level, ['High', 'Critical'], true))->first()
            ?? $active->firstWhere(fn (Project $p) => in_array($p->project_health, ['Critical', 'At Risk', 'Delayed'], true));

        $criticalRisks = ProjectRisk::with('project')
            ->whereIn('project_id', $projectIds)
            ->whereIn('status', ['Open', 'In Progress'])
            ->whereIn('severity', ['High', 'Critical'])
            ->latest()
            ->limit(6)
            ->get();

        $deadlineSoon = $active
            ->filter(fn (Project $p) => $p->planned_completion_date && $p->planned_completion_date->isBetween(now(), now()->addDays(14)))
            ->sortBy('planned_completion_date')
            ->take(5);

        $delayed = $active->filter(fn (Project $p) => $p->planned_completion_date && $p->planned_completion_date->isPast() && $p->progress < 100);

        $readyForNextPhase = $active->filter(function (Project $p) {
            $g = $this->phases->buildPhaseGuidance($p);

            return ! empty($g['ready_for_next_phase']);
        })->take(5);

        $priorityChanges = $rankings->filter(fn ($r) => $r->previous_priority_rank && $r->previous_priority_rank !== $r->priority_rank)->take(5);

        $recommended = [];
        if ($portfolioAnalysis) {
            $recommended = array_slice($portfolioAnalysis->recommended_actions ?? [], 0, 5);
        }
        foreach ($rankings->take(3) as $row) {
            foreach ((array) ($row->recommended_actions ?? []) as $action) {
                if (is_string($action) && $action !== '') {
                    $recommended[] = $action;
                }
            }
        }
        $recommended = array_values(array_unique(array_slice($recommended, 0, 6)));

        return [
            'generated_at' => now()->toIso8601String(),
            'analysis_refreshed_at' => $lastRun?->completed_at?->toIso8601String(),
            'most_important_project' => $topProject ? [
                'id' => $topProject->id,
                'code' => $topProject->project_code,
                'name' => $topProject->name,
                'priority_rank' => $topRank->priority_rank,
                'reason' => $topRank->priority_reason ?: $topRank->analysis,
            ] : null,
            'immediate_attention' => $attention && $attention instanceof Project
                ? ['id' => $attention->id, 'name' => $attention->name, 'health' => $attention->project_health]
                : ($attention?->project ? [
                    'id' => $attention->project->id,
                    'name' => $attention->project->name,
                    'reason' => $attention->priority_reason,
                    'rank' => $attention->priority_rank,
                ] : null),
            'major_active_risks' => $criticalRisks->map(fn (ProjectRisk $r) => [
                'project_id' => $r->project_id,
                'project_name' => $r->project?->name,
                'title' => $r->title,
                'severity' => $r->severity,
            ])->values()->all(),
            'upcoming_deadlines' => $deadlineSoon->map(fn (Project $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'date' => $p->planned_completion_date?->format('Y-m-d'),
                'days' => $p->planned_completion_date ? Carbon::today()->diffInDays($p->planned_completion_date, false) : null,
            ])->values()->all(),
            'projects_at_delay_risk' => $delayed->map(fn (Project $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'days_overdue' => $p->planned_completion_date ? Carbon::today()->diffInDays($p->planned_completion_date, false) : 0,
                'progress' => (float) $p->progress,
            ])->values()->all(),
            'ready_for_next_phase' => $readyForNextPhase->map(fn (Project $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'current_stage' => $p->current_stage,
                'next' => $this->phases->buildPhaseGuidance($p)['next_phase'] ?? null,
            ])->values()->all(),
            'priority_changes' => $priorityChanges->map(fn ($r) => [
                'project_id' => $r->project_id,
                'name' => $r->project?->name,
                'from' => $r->previous_priority_rank,
                'to' => $r->priority_rank,
            ])->values()->all(),
            'recommended_actions' => $recommended,
        ];
    }
}