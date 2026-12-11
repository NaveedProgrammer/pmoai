<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesAccessibleProjects;
use App\Http\Controllers\Concerns\ScopesProjects;
use App\Models\Project;
use App\Models\ProjectStage;
use App\Models\Task;
use App\Services\ActivityLogService;
use App\Services\ProjectProgressService;
use App\Services\WorkItemApprovalService;
use App\Support\Percent;
use App\Support\PmoConstants;
use App\Support\ProjectTabRedirect;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    use AuthorizesAccessibleProjects, ScopesProjects;

    public function __construct(
        private ActivityLogService $activity,
        private ProjectProgressService $progress,
        private WorkItemApprovalService $approvals,
    ) {}

    public function index(Request $request)
    {
        $projectIds = $this->accessibleProjectIds();
        $query = Task::with(['project', 'assignee', 'stage', 'completionRequester'])->whereIn('project_id', $projectIds);
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        }
        if ($request->filled('project_stage_id')) {
            $query->where('project_stage_id', $request->project_stage_id);
        }
        if ($request->filled('search')) {
            $s = $request->search;
            $query->where('title', 'like', "%{$s}%");
        }
        $tasks = $query->latest()->paginate(20)->withQueryString();
        $projects = Project::whereIn('id', $projectIds)->orderBy('name')->get();
        $stages = collect();
        if ($request->filled('project_id') && in_array((int) $request->project_id, $projectIds, true)) {
            $stages = ProjectStage::where('project_id', $request->project_id)
                ->orderBy('sort_order')
                ->get(['id', 'name', 'sort_order', 'status']);
        }

        return view('tasks.index', compact('tasks', 'projects', 'stages'));
    }

    public function myTasks(Request $request)
    {
        $query = Task::with(['project', 'stage'])
            ->where('assigned_user_id', auth()->id());
        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        }
        if ($request->filled('project_stage_id')) {
            $query->where('project_stage_id', $request->project_stage_id);
        }
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        $tasks = $query->latest()->paginate(20)->withQueryString();
        $projects = Project::whereIn('id', $this->accessibleProjectIds())->orderBy('name')->get();
        $stages = collect();
        if ($request->filled('project_id')) {
            $stages = ProjectStage::where('project_id', $request->project_id)
                ->orderBy('sort_order')
                ->get(['id', 'name', 'sort_order', 'status']);
        }

        return view('tasks.my', compact('tasks', 'projects', 'stages'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'project_id' => 'required|exists:projects,id',
            'project_stage_id' => 'nullable|exists:project_stages,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'assigned_user_id' => 'nullable|exists:users,id',
            'priority' => 'nullable|string|max:32',
            'start_date' => 'nullable|date',
            'due_date' => 'nullable|date',
            'estimated_hours' => 'nullable|numeric|min:0',
            'weight' => 'nullable|numeric|min:0|max:100',
            'status' => 'nullable|in:'.implode(',', PmoConstants::TASK_STATUSES),
        ]);

        $this->ensureProjectAccess((int) $data['project_id']);

        $count = Task::withTrashed()->count() + 1;
        $data['task_code'] = 'TSK-'.str_pad((string) $count, 4, '0', STR_PAD_LEFT);
        $task = Task::create($data);
        $project = Project::find($data['project_id']);
        $this->progress->recalculate($project);
        if ($project) {
            $this->activity->logAndScheduleAi(auth()->id(), 'task_created', $project, $task, 'Task created');
        }

        return back()->with('success', 'Task created.');
    }

    public function update(Request $request, Task $task)
    {
        $this->ensureTaskAccess($task);

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'assigned_user_id' => 'nullable|exists:users,id',
            'priority' => 'nullable|string|max:32',
            'start_date' => 'nullable|date',
            'due_date' => 'nullable|date',
            'estimated_hours' => 'nullable|numeric|min:0',
            'actual_hours' => 'nullable|numeric|min:0',
            'weight' => 'nullable|numeric|min:0|max:100',
            'progress' => 'nullable|numeric|min:0|max:100',
            'status' => 'required|in:'.implode(',', PmoConstants::TASK_STATUSES),
            'blocker_reason' => 'nullable|string',
            'project_stage_id' => 'nullable|exists:project_stages,id',
        ]);

        if (array_key_exists('progress', $data)) {
            $data['progress'] = Percent::clamp($data['progress']);
        }

        $wantsComplete = $data['status'] === 'Completed' && $task->status !== 'Completed';
        $project = $task->project;
        $user = auth()->user();

        if ($wantsComplete && $this->approvals->needsApproval($user)) {
            unset($data['status'], $data['progress']);
            $task->update($data);
            $this->approvals->markTaskPendingApproval($task->fresh(), $user);
            $this->activity->log(auth()->id(), 'task_completion_requested', $task, 'Completion submitted for Admin/PM approval');

            return ProjectTabRedirect::afterProjectAction($project, $request, [
                'success' => 'Task sent for Admin/PM approval. Progress will update after approval.',
            ]);
        }

        $completedNow = $wantsComplete;
        if ($completedNow) {
            $data['progress'] = 100;
            $data['approval_status'] = 'approved';
            $data['approved_by'] = $user->id;
            $data['approved_at'] = now();
        }

        $task->update($data);
        $this->progress->recalculate($project);

        if ($completedNow) {
            $health = $this->activity->logAndRefreshHealth(auth()->id(), 'task_updated', $project, $task, 'Task completed');

            return ProjectTabRedirect::afterProjectAction($project, $request, ['success' => 'Task completed. Health is now '.$health.'.']);
        }

        $this->activity->logAndScheduleAi(auth()->id(), 'task_updated', $project, $task, 'Task updated');

        return ProjectTabRedirect::afterProjectAction($project, $request, ['success' => 'Task updated.']);
    }

    public function updateStatus(Request $request, Task $task)
    {
        $this->ensureTaskAccess($task);

        $data = $request->validate([
            'status' => 'required|in:'.implode(',', PmoConstants::TASK_STATUSES),
            'progress' => 'nullable|numeric|min:0|max:100',
        ]);

        $user = auth()->user();
        $project = $task->project;
        $wantsComplete = $data['status'] === 'Completed' && $task->status !== 'Completed';

        if ($wantsComplete && $this->approvals->needsApproval($user)) {
            $this->approvals->markTaskPendingApproval($task, $user);
            $this->activity->log(auth()->id(), 'task_completion_requested', $task, 'Completion submitted for Admin/PM approval');

            return ProjectTabRedirect::afterProjectAction($project, $request, [
                'success' => 'Task sent for Admin/PM approval. Progress will update after approval.',
            ]);
        }

        if ($data['status'] === 'Completed' && ! isset($data['progress'])) {
            $data['progress'] = 100;
        }
        if (array_key_exists('progress', $data)) {
            $data['progress'] = Percent::clamp($data['progress']);
        }

        $completedNow = $wantsComplete;
        if ($completedNow) {
            $data['approval_status'] = 'approved';
            $data['approved_by'] = $user->id;
            $data['approved_at'] = now();
        }

        $task->update(array_filter($data, fn ($v) => $v !== null));
        $this->progress->recalculate($project);

        if ($completedNow) {
            $health = $this->activity->logAndRefreshHealth(auth()->id(), 'task_updated', $project, $task, 'Task status: Completed');

            return ProjectTabRedirect::afterProjectAction($project, $request, ['success' => 'Task completed. Health is now '.$health.'.']);
        }

        $this->activity->logAndScheduleAi(auth()->id(), 'task_updated', $project, $task, 'Task status: '.$data['status']);

        return ProjectTabRedirect::afterProjectAction($project, $request, ['success' => 'Task status updated.']);
    }

    public function approve(Request $request, Task $task)
    {
        $this->ensureTaskAccess($task);
        $project = $task->project;
        $user = auth()->user();

        if (! $project || ! $this->approvals->canApprove($user, $project)) {
            abort(403, 'Only Admin or Project Manager can approve task completion.');
        }

        if (! $task->isPendingApproval()) {
            return ProjectTabRedirect::afterProjectAction($project, $request, ['warning' => 'This task is not waiting for approval.']);
        }

        $note = $request->input('approval_note');
        $this->approvals->approveTask($task, $user, $note);
        $this->progress->recalculate($project->fresh());
        $health = $this->activity->logAndRefreshHealth(auth()->id(), 'task_updated', $project, $task, 'Task completion approved');

        return ProjectTabRedirect::afterProjectAction($project, $request, [
            'success' => 'Task approved and completed. Progress updated. Health is now '.$health.'.',
        ]);
    }

    public function reject(Request $request, Task $task)
    {
        $this->ensureTaskAccess($task);
        $project = $task->project;
        $user = auth()->user();

        if (! $project || ! $this->approvals->canApprove($user, $project)) {
            abort(403, 'Only Admin or Project Manager can reject task completion.');
        }

        if (! $task->isPendingApproval()) {
            return ProjectTabRedirect::afterProjectAction($project, $request, ['warning' => 'This task is not waiting for approval.']);
        }

        $note = $request->input('approval_note');
        $this->approvals->rejectTask($task, $user, $note);
        $this->activity->log(auth()->id(), 'task_completion_rejected', $task, 'Task completion rejected');

        return ProjectTabRedirect::afterProjectAction($project, $request, [
            'success' => 'Task completion rejected. Progress unchanged.',
        ]);
    }
}
