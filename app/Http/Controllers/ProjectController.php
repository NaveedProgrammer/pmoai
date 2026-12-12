<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\ScopesProjects;
use App\Models\ActivityLog;
use App\Models\PmoNotification;
use App\Models\Portfolio;
use App\Models\Project;
use App\Models\ProjectBudgetHistory;
use App\Models\ProjectMember;
use App\Models\ProjectStage;
use App\Models\StageTemplate;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\NotificationService;
use App\Services\ProjectHealthService;
use App\Services\ProjectPhaseService;
use App\Services\ProjectProgressService;
use App\Services\SettingsService;
use App\Support\Percent;
use App\Support\PmoConstants;
use App\Support\ProjectTabRedirect;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProjectController extends Controller
{
    use ScopesProjects;

    public function __construct(
        private ActivityLogService $activity,
        private ProjectProgressService $progress,
        private NotificationService $notifications,
        private SettingsService $settings,
        private ProjectPhaseService $phases,
        private ProjectHealthService $projectHealth,
    ) {}

    public function index(Request $request)
    {
        $query = $this->scopeProjectsForUser(Project::with(['portfolio', 'projectManager', 'latestAiAnalysis']));
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(fn ($q) => $q->where('name', 'like', "%{$s}%")->orWhere('project_code', 'like', "%{$s}%"));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('portfolio_id')) {
            $query->where('portfolio_id', $request->portfolio_id);
        }

        $projects = $query->latest()->paginate(15)->withQueryString();
        $portfolios = Portfolio::orderBy('name')->get();

        return view('projects.index', compact('projects', 'portfolios'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'features' => 'nullable|string|max:10000',
            'description' => 'nullable|string|max:10000',
            'portfolio_id' => 'nullable|exists:portfolios,id',
            'project_manager_id' => 'nullable|exists:users,id',
            'client_name' => 'nullable|string|max:255',
            'start_date' => 'nullable|date|before_or_equal:planned_completion_date',
            'planned_completion_date' => 'nullable|date|after_or_equal:start_date',
            'estimated_budget' => 'nullable|numeric|min:0|max:999999999999.99',
            'actual_cost' => 'nullable|numeric|min:0|max:999999999999.99',
            'business_importance' => 'required|in:'.implode(',', PmoConstants::BUSINESS_IMPORTANCE),
            'status' => 'nullable|in:'.implode(',', PmoConstants::PROJECT_STATUSES),
        ]);

        $project = DB::transaction(function () use ($data) {
            $next = Project::withTrashed()->count() + 1;
            $data['project_code'] = 'PRJ-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
            $data['last_project_update'] = now();
            $data['ai_analysis_pending'] = true;
            $data['actual_cost'] = $data['actual_cost'] ?? 0;
            $data['estimated_budget'] = $data['estimated_budget'] ?? 0;
            $project = Project::create($data);

            $templates = StageTemplate::where('is_active', true)->orderBy('sort_order')->get();
            $firstStageId = null;
            foreach ($templates as $i => $tpl) {
                $stage = ProjectStage::create([
                    'project_id' => $project->id,
                    'stage_template_id' => $tpl->id,
                    'name' => $tpl->name,
                    'description' => $tpl->description,
                    'milestone_progress' => (int) $tpl->progress_percent,
                    'mapped_project_status' => $tpl->mapped_project_status,
                    'completion_criteria' => $tpl->completion_criteria,
                    'is_terminal' => (bool) $tpl->is_terminal,
                    'sort_order' => $i + 1,
                    'status' => $i === 0 ? 'In Progress' : 'Not Started',
                ]);
                if ($i === 0) {
                    $firstStageId = $stage->id;
                }
            }
            $first = $templates->first();
            $project->update([
                'current_stage' => $first?->name ?? 'Initiation',
                'current_project_stage_id' => $firstStageId,
                'progress' => (float) ($first?->progress_percent ?? 0),
                'status' => $first?->mapped_project_status ?? 'In Progress',
            ]);

            if ($data['project_manager_id'] ?? null) {
                ProjectMember::create([
                    'project_id' => $project->id,
                    'user_id' => $data['project_manager_id'],
                    'role' => 'Project Manager',
                ]);
            }

            return $project;
        });

        $this->activity->logAndScheduleAi(auth()->id(), 'project_created', $project, $project, 'Project created');

        return redirect()->route('projects.show', $project)->with('success', 'Project created. AI is preparing at least five tasks and five risks for each stage — open the Stages tab when ready.');
    }

    public function show(Request $request, Project $project)
    {
        $this->progress->recalculate($project);
        $project->refresh()->load([
            'portfolio', 'projectManager', 'stages.responsibleUser', 'tasks.assignee',
            'expenses.category', 'risks', 'members.user', 'resourceAllocations.resource',
            'incomingDependencies.sourceProject', 'outgoingDependencies.dependentProject',
            'budgetHistory', 'latestAiAnalysis',
        ]);
        $activities = ActivityLog::where('subject_type', Project::class)
            ->where('subject_id', $project->id)->latest()->limit(30)->get();
        $users = User::where('is_active', true)->orderBy('name')->get();

        $chartTasks = $project->tasks->groupBy('status')->map->count();
        $chartStages = $project->stages->map(fn ($s) => [
            'name' => $s->name,
            'progress' => (float) $s->progress,
        ])->values();
        $chartExpenses = $project->expenses->groupBy(fn ($e) => $e->category?->name ?? 'Other')->map(fn ($g) => round((float) $g->sum('amount'), 2));
        $chartBudget = [
            'estimated' => (float) $project->estimated_budget,
            'actual' => (float) $project->actual_cost,
        ];
        $chartRiskSeverity = $project->risks->groupBy('severity')->map->count();

        $aiHistory = $project->aiAnalyses()->with('run')->latest()->limit(12)->get();
        $this->phases->finalizeProjectIfDeliveryComplete($project);
        $this->projectHealth->syncBudgetHealth($project);
        $project->refresh();

        $projectNotifications = PmoNotification::where('user_id', auth()->id())
            ->where('project_id', $project->id)
            ->latest()
            ->limit(40)
            ->get();

        $phaseGuidance = $this->phases->buildPhaseGuidance($project);

        $activeProjectTab = ProjectTabRedirect::sanitize($request->query('tab'));

        return view('projects.show', compact(
            'project', 'activities', 'users', 'aiHistory', 'projectNotifications',
            'chartTasks', 'chartStages', 'chartExpenses', 'chartBudget', 'chartRiskSeverity',
            'phaseGuidance', 'activeProjectTab'
        ))->with([
            'pmoAssistantChatUrl' => route('projects.ai-chat', $project),
            'pmoAssistantChatScope' => 'project',
            'pmoAssistantChatTitle' => 'Ask AI — '.$project->project_code,
            'pmoAssistantChatSubtitle' => '(this project only)',
            'pmoAssistantChatIntro' => 'Hi — I can help with tasks, stages, budget, risks, and status for '.$project->name.' only. I won\'t answer questions about other projects.',
        ]);
    }

    public function update(Request $request, Project $project)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'features' => 'nullable|string|max:10000',
            'description' => 'nullable|string|max:10000',
            'portfolio_id' => 'nullable|exists:portfolios,id',
            'project_manager_id' => 'nullable|exists:users,id',
            'client_name' => 'nullable|string|max:255',
            'start_date' => 'nullable|date',
            'planned_completion_date' => 'nullable|date',
            'actual_completion_date' => 'nullable|date',
            'estimated_budget' => 'nullable|numeric|min:0|max:999999999999.99',
            'actual_cost' => 'nullable|numeric|min:0|max:999999999999.99',
            'progress' => 'nullable|numeric|min:0|max:100',
            'manual_progress' => 'nullable|boolean',
            'business_importance' => 'required|in:'.implode(',', PmoConstants::BUSINESS_IMPORTANCE),
            'status' => 'required|in:'.implode(',', PmoConstants::PROJECT_STATUSES),
            'notes' => 'nullable|string',
        ]);

        if (isset($data['estimated_budget']) && (float) $data['estimated_budget'] !== (float) $project->estimated_budget) {
            ProjectBudgetHistory::create([
                'project_id' => $project->id,
                'previous_budget' => $project->estimated_budget,
                'new_budget' => $data['estimated_budget'],
                'reason' => $request->input('budget_change_reason'),
                'changed_by' => auth()->id(),
            ]);
        }

        if (array_key_exists('progress', $data)) {
            $data['progress'] = Percent::clamp($data['progress']);
        }

        if ($request->boolean('manual_progress') && isset($data['progress'])) {
            $this->activity->log(auth()->id(), 'manual_progress', $project, 'Manual progress set to '.$data['progress'].'%', [
                'from' => $project->progress,
                'to' => $data['progress'],
            ]);
        }

        $data['last_project_update'] = now();
        $project->update($data);
        $this->projectHealth->syncBudgetHealth($project->fresh());

        $this->activity->logAndScheduleAi(auth()->id(), 'project_updated', $project->fresh(), $project, 'Project updated');
        $this->notifications->generateDeterministicAlerts($project->fresh(), $this->settings);

        return ProjectTabRedirect::afterProjectAction($project, $request, [
            'success' => 'Project updated. AI will refresh after recent changes.',
        ]);
    }

    public function destroy(Project $project)
    {
        $project->delete();

        return redirect()->route('projects.index')->with('success', 'Project deleted.');
    }
}