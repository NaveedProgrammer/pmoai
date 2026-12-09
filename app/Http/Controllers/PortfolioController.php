<?php

namespace App\Http\Controllers;

use App\Models\Portfolio;
use App\Models\Project;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Support\PmoConstants;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PortfolioController extends Controller
{
    public function __construct(private ActivityLogService $activity) {}

    public function index(Request $request, AIAnalysisController $ai)
    {
        $query = Portfolio::with('manager')->withCount('projects');
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")->orWhere('portfolio_code', 'like', "%{$s}%");
            });
        }
        $portfolios = $query->latest()->paginate(12)->withQueryString();

        $rankings = $ai->latestProjectRankings();
        $rankingsByPortfolio = $rankings->groupBy(fn ($row) => (int) ($row->project?->portfolio_id ?? 0));

        return view('portfolios.index', compact('portfolios', 'rankings', 'rankingsByPortfolio'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'manager_id' => 'nullable|exists:users,id',
            'start_date' => 'nullable|date',
            'target_completion_date' => 'nullable|date',
            'status' => 'nullable|string|max:32',
            'objectives' => 'nullable|string',
        ]);

        $data['portfolio_code'] = 'PF-'.strtoupper(Str::random(6));
        $portfolio = Portfolio::create($data);
        $this->activity->log(auth()->id(), 'portfolio_created', $portfolio, 'Portfolio created');

        return back()->with('success', 'Portfolio created.');
    }

    public function show(Portfolio $portfolio, AIAnalysisController $ai)
    {
        $portfolio->load(['manager', 'projects.projectManager', 'projects.latestAiAnalysis', 'projects.risks']);
        $analysis = $ai->latestPortfolioAnalysis($portfolio->id);
        $rankings = $ai->latestProjectRankings()->filter(fn ($r) => $r->project?->portfolio_id === $portfolio->id);

        $stats = [
            'total' => $portfolio->projects->count(),
            'active' => $portfolio->projects->filter(fn ($p) => $p->isActive())->count(),
            'completed' => $portfolio->projects->where('status', 'Completed')->count(),
            'delayed' => $portfolio->projects->filter(fn ($p) => $p->isActive() && $p->planned_completion_date && $p->planned_completion_date->isPast())->count(),
            'critical' => $portfolio->projects->filter(fn ($p) => in_array($p->project_health, ['Critical', 'At Risk'], true))->count(),
            'avg_progress' => round((float) $portfolio->projects->avg('progress'), 1),
            'health' => $analysis?->portfolio_health ?? 'Insufficient Data',
        ];

        return view('portfolios.show', compact('portfolio', 'analysis', 'rankings', 'stats'));
    }

    public function update(Request $request, Portfolio $portfolio)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'manager_id' => 'nullable|exists:users,id',
            'start_date' => 'nullable|date',
            'target_completion_date' => 'nullable|date',
            'status' => 'nullable|string|max:32',
            'objectives' => 'nullable|string',
        ]);
        $portfolio->update($data);

        return back()->with('success', 'Portfolio updated.');
    }

    public function destroy(Portfolio $portfolio)
    {
        $portfolio->delete();

        return redirect()->route('portfolios.index')->with('success', 'Portfolio deleted.');
    }
}