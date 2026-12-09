<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesProjects;
use App\Models\Portfolio;
use App\Models\Project;
use App\Models\ProjectRisk;
use App\Models\ProjectStage;
use App\Models\ResourceAllocation;
use App\Services\ProjectMetricsService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    use ScopesProjects;

    public function projectCompletion(Project $project, ProjectMetricsService $metrics)
    {
        $projectIds = $this->accessibleProjectIds();
        if (! in_array($project->id, $projectIds, true)) {
            abort(403);
        }

        $project->load([
            'portfolio', 'projectManager', 'stages', 'tasks', 'expenses.category',
            'risks', 'members.user', 'aiAnalyses',
        ]);

        $stageSummaries = $project->stages->map(function (ProjectStage $stage) use ($project) {
            $tasks = $project->tasks->where('project_stage_id', $stage->id);

            return [
                'name' => $stage->name,
                'status' => $stage->status,
                'progress' => (float) $stage->progress,
                'tasks_total' => $tasks->count(),
                'tasks_completed' => $tasks->where('status', 'Completed')->count(),
                'blockers' => $stage->blockers,
            ];
        });

        $resolvedRisks = $project->risks->filter(fn (ProjectRisk $r) => in_array($r->status, ['Resolved', 'Closed'], true));
        $openRisks = $project->risks->filter->isOpen();
        $initialRisks = $project->risks->sortBy('identified_date')->take(10);

        $report = [
            'generated_at' => now(),
            'metrics' => $metrics->buildProjectMetrics($project),
            'objectives' => $project->description,
            'stage_summaries' => $stageSummaries,
            'milestones' => $project->tasks->where('status', 'Completed')->pluck('title')->values(),
            'deliverables' => $project->tasks->where('status', 'Completed')->pluck('title')->values(),
            'budget' => [
                'estimated' => (float) $project->estimated_budget,
                'actual' => (float) $project->actual_cost,
                'variance' => (float) $project->estimated_budget - (float) $project->actual_cost,
            ],
            'risks' => [
                'initial' => $initialRisks,
                'resolved_count' => $resolvedRisks->count(),
                'open_count' => $openRisks->count(),
                'resolved' => $resolvedRisks,
                'remaining' => $openRisks,
            ],
            'ai_timeline' => $project->aiAnalyses()->latest()->limit(10)->get(),
            'final_progress' => (float) $project->progress,
            'final_status' => $project->status,
            'charts' => [
                'tasks_by_status' => $project->tasks->groupBy('status')->map(fn ($g, $status) => [
                    'label' => $status,
                    'value' => $g->count(),
                ])->values()->all(),
                'stages' => $stageSummaries->map(fn ($s) => [
                    'name' => $s['name'],
                    'progress' => $s['progress'],
                ])->values()->all(),
                'budget' => [
                    'estimated' => (float) $project->estimated_budget,
                    'actual' => (float) $project->actual_cost,
                ],
                'risks_outcome' => [
                    ['label' => 'Resolved / closed', 'value' => $resolvedRisks->count()],
                    ['label' => 'Still open', 'value' => $openRisks->count()],
                ],
                'expenses_by_category' => $project->expenses
                    ->groupBy(fn ($e) => $e->category?->name ?? 'Other')
                    ->map(fn ($g) => round((float) $g->sum('amount'), 2))
                    ->all(),
            ],
        ];

        if (request()->get('export') === 'csv') {
            return $this->completionCsv($project, $report);
        }

        return view('reports.project-completion', compact('project', 'report'));
    }

    protected function completionCsv(Project $project, array $report): StreamedResponse
    {
        $filename = 'project-completion-'.$project->project_code.'-'.date('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($project, $report) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Project Completion Report', $project->project_code]);
            fputcsv($out, ['Name', $project->name]);
            fputcsv($out, ['Status', $project->status]);
            fputcsv($out, ['Progress %', $report['final_progress']]);
            fputcsv($out, ['Estimated budget', $report['budget']['estimated']]);
            fputcsv($out, ['Actual cost', $report['budget']['actual']]);
            fputcsv($out, ['Resolved risks', $report['risks']['resolved_count']]);
            fputcsv($out, ['Open risks', $report['risks']['open_count']]);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    public function index()
    {
        $projectIds = $this->accessibleProjectIds();
        $projects = Project::whereIn('id', $projectIds)->get();
        $summaryChart = [
            'labels' => $projects->pluck('project_code')->all(),
            'progress' => $projects->pluck('progress')->map(fn ($v) => (float) $v)->all(),
        ];

        $reportStats = [
            'projects' => $projects->count(),
            'active' => $projects->whereNotIn('status', ['Completed', 'Cancelled'])->count(),
            'avg_progress' => round((float) $projects->avg('progress'), 1),
            'open_risks' => ProjectRisk::query()
                ->whereIn('project_id', $projectIds)
                ->whereNotIn('status', ['Resolved', 'Closed'])
                ->count(),
        ];

        return view('reports.index', compact('summaryChart', 'reportStats'));
    }

    public function show(string $type, Request $request, AIAnalysisController $ai)
    {
        $projectIds = $this->accessibleProjectIds();
        $projectsQuery = Project::with('portfolio')->whereIn('id', $projectIds);
        if ($request->filled('portfolio_id')) {
            $projectsQuery->where('portfolio_id', $request->portfolio_id);
        }
        if ($request->filled('status')) {
            $projectsQuery->where('status', $request->status);
        }
        $projectModels = $projectsQuery->get();

        $rows = collect();
        $title = ucwords(str_replace('-', ' ', $type));
        $chart = null;

        switch ($type) {
            case 'project-performance':
                $rows = $projectModels;
                $chart = [
                    'type' => 'bar',
                    'id' => 'reportChart',
                    'series' => [
                        ['name' => 'Progress %', 'data' => $projectModels->pluck('progress')->map(fn ($v) => (float) $v)->all()],
                    ],
                    'categories' => $projectModels->pluck('name')->all(),
                ];
                break;
            case 'budget-utilization':
                $rows = $projectModels->map(fn ($p) => [
                    'code' => $p->project_code,
                    'name' => $p->name,
                    'estimated' => $p->estimated_budget,
                    'actual' => $p->actual_cost,
                    'utilization' => $p->budgetUtilization(),
                ]);
                $chart = [
                    'type' => 'bar',
                    'id' => 'reportChart',
                    'series' => [
                        ['name' => 'Estimated', 'data' => $projectModels->pluck('estimated_budget')->map(fn ($v) => (float) $v)->all()],
                        ['name' => 'Actual', 'data' => $projectModels->pluck('actual_cost')->map(fn ($v) => (float) $v)->all()],
                    ],
                    'categories' => $projectModels->pluck('project_code')->all(),
                ];
                break;
            case 'risks-issues':
                $rows = ProjectRisk::with('project')->whereIn('project_id', $projectIds)->get();
                $bySeverity = $rows->groupBy('severity')->map->count();
                $chart = [
                    'type' => 'donut',
                    'id' => 'reportChart',
                    'series' => $bySeverity->values()->all(),
                    'labels' => $bySeverity->keys()->all(),
                ];
                break;
            case 'resource-allocation':
                $rows = ResourceAllocation::with(['resource', 'project'])->whereIn('project_id', $projectIds)->get();
                $byProject = $rows->groupBy(fn ($r) => $r->project?->project_code ?? 'Unknown')
                    ->map(fn ($g) => round($g->sum('allocated_hours_per_week'), 1));
                $chart = [
                    'type' => 'bar',
                    'id' => 'reportChart',
                    'series' => [
                        ['name' => 'Hours / week', 'data' => $byProject->values()->all()],
                    ],
                    'categories' => $byProject->keys()->all(),
                ];
                break;
            case 'ai-priority':
                $rows = $ai->latestProjectRankings()->filter(fn ($r) => in_array($r->project_id, $projectIds, true));
                $chart = [
                    'type' => 'bar',
                    'id' => 'reportChart',
                    'series' => [
                        ['name' => 'Priority score', 'data' => $rows->pluck('priority_score')->map(fn ($v) => (float) $v)->all()],
                    ],
                    'categories' => $rows->map(fn ($r) => $r->project?->project_code)->all(),
                ];
                break;
            default:
                $rows = $projectModels;
                $chart = [
                    'type' => 'donut',
                    'id' => 'reportChart',
                    'series' => $projectModels->groupBy('status')->map->count()->values()->all(),
                    'labels' => $projectModels->groupBy('status')->map->count()->keys()->all(),
                ];
        }

        if ($request->get('export') === 'csv') {
            return $this->csvExport($type, $rows);
        }

        $portfolios = Portfolio::orderBy('name')->get();

        return view('reports.show', compact('type', 'title', 'rows', 'portfolios', 'chart'));
    }

    protected function csvExport(string $type, $rows): StreamedResponse
    {
        $filename = 'report-'.$type.'-'.date('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            if ($rows->isEmpty()) {
                fputcsv($out, ['message']);
                fputcsv($out, ['No data']);
                fclose($out);

                return;
            }
            $first = $rows->first();
            if ($first instanceof ResourceAllocation) {
                fputcsv($out, ['Employee', 'Designation', 'Project code', 'Project name', 'Hours per week', 'Start', 'End', 'Notes']);
                foreach ($rows as $allocation) {
                    fputcsv($out, [
                        $allocation->resource?->employee_name,
                        $allocation->resource?->designation,
                        $allocation->project?->project_code,
                        $allocation->project?->name,
                        $allocation->allocated_hours_per_week,
                        $allocation->start_date?->format('Y-m-d'),
                        $allocation->end_date?->format('Y-m-d'),
                        $allocation->notes,
                    ]);
                }
            } elseif (is_array($first)) {
                fputcsv($out, array_keys($first));
                foreach ($rows as $row) {
                    fputcsv($out, array_values($row));
                }
            } elseif (is_object($first)) {
                fputcsv($out, array_keys($first->toArray()));
                foreach ($rows as $row) {
                    fputcsv($out, array_values($row->toArray()));
                }
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv']);
    }
}