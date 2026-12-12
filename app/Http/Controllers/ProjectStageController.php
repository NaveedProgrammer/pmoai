<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectStage;
use App\Services\ActivityLogService;
use App\Services\NotificationService;
use App\Services\ProjectPhaseService;
use App\Support\Percent;
use App\Support\ProjectTabRedirect;
use App\Services\ProjectProgressService;
use Illuminate\Http\Request;

class ProjectStageController extends Controller
{
    public function __construct(
        private ActivityLogService $activity,
        private ProjectProgressService $progress,
        private ProjectPhaseService $phases,
        private NotificationService $notifications,
    ) {}

    public function index(Request $request)
    {
        $query = ProjectStage::with(['project', 'responsibleUser']);
        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        }
        $stages = $query->orderBy('project_id')->orderBy('sort_order')->paginate(20)->withQueryString();
        $projects = Project::orderBy('name')->get(['id', 'name', 'project_code']);

        return view('stages.index', compact('stages', 'projects'));
    }

    public function update(Request $request, ProjectStage $stage)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'responsible_user_id' => 'nullable|exists:users,id',
            'planned_start_date' => 'nullable|date',
            'planned_completion_date' => 'nullable|date',
            'actual_start_date' => 'nullable|date',
            'actual_completion_date' => 'nullable|date',
            'progress' => 'required|numeric|min:0|max:100',
            'status' => 'required|string|max:32',
            'blockers' => 'nullable|string',
            'required_resources' => 'nullable|string',
        ]);

        if (array_key_exists('progress', $data)) {
            $data['progress'] = Percent::clamp($data['progress']);
        }

        $wasCompleted = $stage->status === 'Completed';
        $previousStatus = $stage->status;
        $previousProgress = (float) $stage->progress;
        $stage->update($data);
        $stage->refresh();
        $project = $stage->project;
        $project->load('stages');

        if (! ($data['status'] === 'Completed' && ! $wasCompleted)) {
            $this->phases->setCurrentStage($project, $stage);
        }

        $project->refresh();
        $this->progress->recalculate($project->fresh(['stages', 'tasks']));
        $this->phases->finalizeProjectIfDeliveryComplete($project->fresh(['stages', 'tasks']));
        $project->refresh();

        if ($project->isActive()) {
            $this->notifications->notifyStageChange($project, $stage, [
                'previous_status' => $previousStatus,
                'previous_progress' => $previousProgress,
            ]);
        }

        $this->activity->logAndScheduleAi(auth()->id(), 'stage_updated', $project, $stage, 'Stage updated: '.$stage->name);

        return ProjectTabRedirect::afterProjectAction($project, $request, ['success' => 'Stage updated.']);
    }

    public function approve(Request $request, Project $project, ProjectStage $stage)
    {
        $user = $request->user();
        if (! $user || ! $user->isAdministrator()) {
            abort(403, 'Only an administrator can approve a stage.');
        }

        if ((int) $stage->project_id !== (int) $project->id) {
            abort(404);
        }

        $project->load(['stages', 'tasks', 'risks']);
        $current = $this->phases->currentStage($project);
        if (! $current || (int) $current->id !== (int) $stage->id) {
            return ProjectTabRedirect::afterProjectAction($project, $request, [
                'error' => 'Approve the stage that is current.',
            ]);
        }

        if (! $this->phases->stageWorkIsComplete($stage, $project)) {
            return ProjectTabRedirect::afterProjectAction($project, $request, [
                'error' => 'Finish every task and risk in '.$stage->name.' before approval.',
            ]);
        }

        $this->phases->approveStageGate($project, $stage, $user);
        $this->progress->recalculate($project->fresh());
        $project->refresh();
        $this->activity->logAndScheduleAi(auth()->id(), 'stage_updated', $project, $stage, 'Administrator approved '.$stage->name);

        $nextName = $project->current_stage;
        $message = $project->status === 'Completed'
            ? $stage->name.' approved. The project is complete.'
            : $stage->name.' approved. '.$nextName.' is now the current stage.';

        return ProjectTabRedirect::afterProjectAction($project, $request, ['success' => $message]);
    }
}