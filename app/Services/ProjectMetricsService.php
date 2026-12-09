<?php

namespace App\Services;

use App\Models\Project;
use App\Models\ProjectDependency;
use App\Models\Resource;
use App\Models\Task;
use Carbon\Carbon;

class ProjectMetricsService
{
    public function __construct(
        private ProjectPhaseService $phases,
        private AiDetectedRiskService $aiRisks,
    ) {}

    public function buildProjectMetrics(Project $project): array
    {
        $project->loadMissing([
            'stages', 'tasks', 'expenses', 'risks', 'resourceAllocations.resource',
            'incomingDependencies.sourceProject', 'outgoingDependencies.dependentProject',
        ]);

        $today = Carbon::today();
        $deadline = $project->planned_completion_date;
        $daysRemaining = $deadline ? $today->diffInDays($deadline, false) : null;
        $daysOverdue = ($daysRemaining !== null && $daysRemaining < 0) ? abs($daysRemaining) : 0;

        $totalDuration = ($project->start_date && $deadline)
            ? max(1, $project->start_date->diffInDays($deadline))
            : null;
        $elapsed = ($project->start_date && $totalDuration)
            ? min($totalDuration, $project->start_date->diffInDays($today))
            : null;
        $plannedProgress = ($elapsed !== null && $totalDuration)
            ? round(($elapsed / $totalDuration) * 100, 2)
            : null;

        $overdueTasks = $project->tasks->filter(fn (Task $t) => $t->isOverdue())->count();
        $blockedTasks = $project->tasks->where('status', 'Blocked')->count();
        $openRisks = $project->risks->filter->isOpen()->count();
        $blockedStages = $project->stages->where('status', 'Blocked')->count();

        $budgetUtil = $project->budgetUtilization();
        $remaining = $project->remainingBudget();
        $variance = $remaining;

        $progressFrac = max(0.01, (float) $project->progress / 100);
        $eac = ((float) $project->progress > 0)
            ? round((float) $project->actual_cost / $progressFrac, 2)
            : null;

        $allocHours = (float) $project->resourceAllocations->sum('allocated_hours_per_week');
        $resourceUtil = $allocHours > 0 ? min(100, round($allocHours / 40 * 100, 2)) : null;

        $blockedDeps = ProjectDependency::where('dependent_project_id', $project->id)
            ->where('status', 'Active')
            ->get()
            ->filter(function ($dep) {
                $source = $dep->sourceProject;
                return $source && ! in_array($source->status, ['Completed'], true);
            })->count();

        $daysSinceUpdate = $project->last_project_update
            ? $project->last_project_update->diffInDays(now())
            : null;

        $riskCtx = $this->aiRisks->riskContextForProject($project);
        $phaseGuidance = $this->phases->buildPhaseGuidance($project);

        return [
            'project_id' => $project->id,
            'project_code' => $project->project_code,
            'name' => $project->name,
            'description' => mb_substr((string) $project->description, 0, 4000),
            'portfolio_id' => $project->portfolio_id,
            'status' => $project->status,
            'business_importance' => $project->business_importance,
            'current_stage' => $project->current_stage,
            'progress_percent' => (float) $project->progress,
            'planned_progress_percent' => $plannedProgress,
            'days_remaining' => $daysRemaining,
            'days_overdue' => $daysOverdue,
            'estimated_budget' => (float) $project->estimated_budget,
            'actual_cost' => (float) $project->actual_cost,
            'budget_utilization_percent' => $budgetUtil,
            'budget_variance' => $variance,
            'estimated_cost_at_completion' => $eac,
            'overdue_tasks' => $overdueTasks,
            'blocked_tasks' => $blockedTasks,
            'blocked_stages' => $blockedStages,
            'open_risks' => $openRisks,
            'blocked_dependencies' => $blockedDeps,
            'resource_allocated_hours_week' => $allocHours,
            'resource_utilization_hint' => $resourceUtil,
            'days_since_last_update' => $daysSinceUpdate,
            'stage_blockers' => $project->stages->whereNotNull('blockers')->pluck('blockers')->take(3)->values(),
            'dependencies_waiting_on' => $project->incomingDependencies->map(fn ($d) => [
                'source_project_id' => $d->source_project_id,
                'source_status' => $d->sourceProject?->status,
                'source_progress' => $d->sourceProject?->progress,
            ])->values(),
            'active_risks' => $riskCtx['active_risks'],
            'resolved_risks' => $riskCtx['resolved_risks'],
            'active_risk_count' => count($riskCtx['active_risks']),
            'resolved_risk_count' => count($riskCtx['resolved_risks']),
            'phase_guidance' => $phaseGuidance,
        ];
    }

    public function dashboardKpis(?callable $scope = null): array
    {
        $q = Project::query();
        if ($scope) {
            $scope($q);
        }

        $projects = $q->get();
        $active = $projects->filter(fn ($p) => $p->isActive());

        return [
            'total_projects' => $projects->count(),
            'active_projects' => $active->count(),
            'completed_projects' => $projects->where('status', 'Completed')->count(),
            'on_track' => $active->where('project_health', 'On Track')->count(),
            'at_risk' => $active->whereIn('project_health', ['At Risk', 'Critical'])->count(),
            'delayed' => $active->where('project_health', 'Delayed')->count(),
            'total_estimated_budget' => (float) $projects->sum('estimated_budget'),
            'total_actual_cost' => (float) $projects->sum('actual_cost'),
        ];
    }

    public function resourceStats(): array
    {
        $resources = Resource::with('allocations')->get();
        $overloaded = $resources->filter(function ($r) {
            return (float) $r->allocations->sum('allocated_hours_per_week') > (float) $r->available_hours_per_week;
        });

        return [
            'total' => $resources->count(),
            'available' => $resources->where('availability_status', 'Available')->count(),
            'allocated' => $resources->where('availability_status', 'Allocated')->count(),
            'overloaded' => $overloaded->count(),
        ];
    }
}