<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesProjects;
use App\Models\AiAnalysisRun;
use App\Models\AiProjectAnalysis;
use App\Models\Portfolio;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Request;

class AiInsightsController extends Controller
{
    use ScopesProjects;

    public function index(Request $request, AIAnalysisController $ai)
    {
        $portfolioAnalysis = $ai->latestPortfolioAnalysis();
        if ($portfolioAnalysis) {
            $portfolioAnalysis->load('run');
        }
        $demoAiSeeded = AiAnalysisRun::where('trigger', 'demo_seed')->where('status', 'completed')->exists();
        $rankings = $ai->latestProjectRankings()
            ->filter(fn ($r) => in_array($r->project_id, $this->accessibleProjectIds(), true));

        if ($request->filled('portfolio_id')) {
            $rankings = $rankings->filter(fn ($r) => (int) $r->project?->portfolio_id === (int) $request->portfolio_id);
        }
        if ($request->filled('risk_level')) {
            $rankings = $rankings->where('risk_level', $request->risk_level);
        }
        if ($request->filled('project_health')) {
            $rankings = $rankings->where('project_health', $request->project_health);
        }

        $history = AiAnalysisRun::with('portfolioAnalysis')->latest()->paginate(10);
        $portfolios = Portfolio::orderBy('name')->get();
        $managers = User::where('role', 'project_manager')->orderBy('name')->get();

        return view('ai.insights', compact('portfolioAnalysis', 'rankings', 'history', 'portfolios', 'managers', 'demoAiSeeded'));
    }
}