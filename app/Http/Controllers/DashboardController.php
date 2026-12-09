<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesProjects;
use App\Models\ActivityLog;
use App\Models\AiAnalysisRun;
use App\Models\Project;
use App\Models\Task;
use App\Services\AiDashboardSummaryService;
use App\Services\ProjectMetricsService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    use ScopesProjects;

    public function __construct(
        private AIAnalysisController $ai,
        private ProjectMetricsService $metrics,
        private AiDashboardSummaryService $aiSummary,
    ) {}

    public function index(Request $request)
    {
        $projectQuery = $this->scopeProjectsForUser(Project::query());
        $kpis = $this->metrics->dashboardKpis(fn ($q) => $this->scopeProjectsForUser($q));

        $projects = (clone $projectQuery)->with(['portfolio', 'latestAiAnalysis'])->get();
        $rankings = $this->ai->latestProjectRankings()
            ->filter(fn ($r) => in_array($r->project_id, $projects->pluck('id')->all(), true));

        $portfolioAnalysis = $this->ai->latestPortfolioAnalysis();
        $lastRun = AiAnalysisRun::where('status', 'completed')->latest('id')->first();
        $pendingRun = AiAnalysisRun::whereIn('status', ['pending', 'analyzing'])->latest('id')->first();

        $attention = $projects->filter(function (Project $p) {
            return $p->latestAiAnalysis?->requires_attention
                || in_array($p->project_health, ['At Risk', 'Critical', 'Delayed', 'Needs Attention'], true);
        });

        $chartStatus = $projects->groupBy('status')->map->count();
        $chartBudget = $projects->take(10)->map(fn ($p) => [
            'name' => $p->project_code,
            'estimated' => (float) $p->estimated_budget,
            'actual' => (float) $p->actual_cost,
        ])->values();
        $chartProgress = $projects->take(10)->map(fn ($p) => [
            'name' => $p->project_code,
            'progress' => (float) $p->progress,
        ])->values();
        $chartRisk = $projects->groupBy(fn ($p) => $p->latestAiAnalysis?->risk_level ?? 'Unrated')->map->count();
        $chartPortfolio = $projects
            ->groupBy(fn ($p) => $p->portfolio?->name ?? 'Unassigned')
            ->map(fn ($g) => round((float) $g->avg('progress'), 1))
            ->sortKeys()
            ->map(fn ($progress, $name) => ['name' => $name, 'progress' => $progress])
            ->values();

        $accessibleIds = $projects->pluck('id')->all();
        $overdueTasks = Task::whereIn('project_id', $accessibleIds)
            ->where('status', '!=', 'Completed')
            ->whereDate('due_date', '<', now())
            ->with('project')
            ->limit(10)
            ->get();

        $activities = ActivityLog::with('user')->latest()->limit(12)->get();
        $dashboardSummary = $this->aiSummary->build($projects, $rankings, $portfolioAnalysis, $lastRun);

        return view('dashboard.index', compact(
            'kpis', 'rankings', 'portfolioAnalysis', 'lastRun', 'pendingRun',
            'attention', 'chartStatus', 'chartBudget', 'chartProgress', 'chartRisk',
            'chartPortfolio', 'overdueTasks', 'activities', 'projects', 'dashboardSummary'
        ));
    }
}