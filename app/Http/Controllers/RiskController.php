<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesAccessibleProjects;
use App\Http\Controllers\Concerns\ScopesProjects;
use App\Models\Project;
use App\Models\ProjectRisk;
use App\Models\ProjectStage;
use App\Services\ActivityLogService;
use App\Services\NotificationService;
use App\Services\WorkItemApprovalService;
use App\Support\PmoConstants;
use App\Support\ProjectTabRedirect;
use Illuminate\Http\Request;

class RiskController extends Controller
{
    use AuthorizesAccessibleProjects, ScopesProjects;

    public function __construct(
        private ActivityLogService $activity,
        private NotificationService $notifications,
        private WorkItemApprovalService $approvals,
    ) {}

    public function index(Request $request)
    {
        $projectIds = $this->accessibleProjectIds();
        $query = ProjectRisk::with(['project', 'stage', 'completionRequester'])->whereIn('project_id', $projectIds);
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('project_id')) {
            $query->where('project_id', $request->project_id);
        }
        if ($request->filled('project_stage_id')) {
            $query->where('project_stage_id', $request->project_stage_id);
        }
        $risks = $query->latest()->paginate(20)->withQueryString();
        $projects = Project::whereIn('id', $projectIds)->orderBy('name')->get();
        $stages = collect();
        if ($request->filled('project_id') && in_array((int) $request->project_id, $projectIds, true)) {
            $stages = ProjectStage::where('project_id', $request->project_id)
                ->orderBy('sort_order')
                ->get(['id', 'name', 'sort_order', 'status']);
        }

        return view('risks.index', compact('risks', 'projects', 'stages'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'project_id' => 'required|exists:projects,id',
            'project_stage_id' => 'nullable|exists:project_stages,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'nullable|in:Risk,Issue',
            'severity' => 'required|in:'.implode(',', PmoConstants::RISK_SEVERITY),
            'status' => 'nullable|in:'.implode(',', PmoConstants::RISK_STATUSES),
            'probability' => 'nullable|string|max:32',
            'impact' => 'nullable|string|max:32',
            'responsible_user_id' => 'nullable|exists:users,id',
            'identified_date' => 'nullable|date',
            'target_resolution_date' => 'nullable|date',
            'mitigation_action' => 'nullable|string',
        ]);

        $this->ensureProjectAccess((int) $data['project_id']);

        $count = ProjectRisk::withTrashed()->count() + 1;
        $data['risk_code'] = 'RISK-'.str_pad((string) $count, 4, '0', STR_PAD_LEFT);
        $data['status'] = $data['status'] ?? 'Open';
        $risk = ProjectRisk::create($data);
        $project = Project::find($data['project_id']);
        if ($project) {
            $this->activity->logAndScheduleAi(auth()->id(), 'risk_added', $project, $risk, 'Risk or issue recorded');
        }

        return back()->with('success', 'Record created.');
    }

    public function update(Request $request, ProjectRisk $risk)
    {
        $this->ensureRiskAccess($risk);

        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'nullable|in:Risk,Issue',
            'severity' => 'required|in:'.implode(',', PmoConstants::RISK_SEVERITY),
            'status' => 'required|in:'.implode(',', PmoConstants::RISK_STATUSES),
            'mitigation_action' => 'nullable|string',
            'target_resolution_date' => 'nullable|date',
        ]);

        $user = auth()->user();
        $project = $risk->project;
        $wantsResolve = in_array($data['status'], ['Resolved', 'Closed'], true)
            && ! in_array($risk->status, ['Resolved', 'Closed'], true);

        if ($wantsResolve && $this->approvals->needsApproval($user)) {
            unset($data['status']);
            $risk->update($data);
            $this->approvals->markRiskPendingApproval($risk->fresh(), $user);
            $this->activity->log(auth()->id(), 'risk_resolve_requested', $risk, 'Resolve submitted for Admin/PM approval');

            return ProjectTabRedirect::afterProjectAction($project, $request, [
                'success' => 'Risk sent for Admin/PM approval. It will close after approval.',
            ]);
        }

        $resolvedNow = $wantsResolve;
        if ($resolvedNow) {
            $data['approval_status'] = 'approved';
            $data['approved_by'] = $user->id;
            $data['approved_at'] = now();
        }

        $risk->update($data);

        if ($project && $resolvedNow) {
            $this->notifications->clearActiveRiskAlertsForProject($project);
            $health = $this->activity->logAndRefreshHealth(auth()->id(), 'risk_resolved', $project, $risk, 'Risk '.$data['status']);

            return ProjectTabRedirect::afterProjectAction($project, $request, ['success' => 'Risk '.$data['status'].'. Health is now '.$health.'.']);
        }
        if ($project) {
            $this->activity->logAndScheduleAi(auth()->id(), 'risk_updated', $project, $risk, 'Risk updated');
        }

        return ProjectTabRedirect::afterProjectAction($project, $request, ['success' => 'Updated.']);
    }

    public function updateStatus(Request $request, ProjectRisk $risk)
    {
        $this->ensureRiskAccess($risk);

        $data = $request->validate([
            'status' => 'required|in:'.implode(',', PmoConstants::RISK_STATUSES),
        ]);

        $user = auth()->user();
        $project = $risk->project;
        $wantsResolve = in_array($data['status'], ['Resolved', 'Closed'], true)
            && ! in_array($risk->status, ['Resolved', 'Closed'], true);

        if ($wantsResolve && $this->approvals->needsApproval($user)) {
            $this->approvals->markRiskPendingApproval($risk, $user);
            $this->activity->log(auth()->id(), 'risk_resolve_requested', $risk, 'Resolve submitted for Admin/PM approval');

            return ProjectTabRedirect::afterProjectAction($project, $request, [
                'success' => 'Risk sent for Admin/PM approval. It will close after approval.',
            ]);
        }

        $resolvedNow = $wantsResolve;
        if ($resolvedNow) {
            $data['approval_status'] = 'approved';
            $data['approved_by'] = $user->id;
            $data['approved_at'] = now();
        }

        $risk->update($data);

        if ($project) {
            if (in_array($data['status'], ['Resolved', 'Closed'], true)) {
                $this->notifications->clearActiveRiskAlertsForProject($project);
            }
            if ($resolvedNow) {
                $health = $this->activity->logAndRefreshHealth(auth()->id(), 'risk_resolved', $project, $risk, 'Risk status: '.$data['status']);

                return ProjectTabRedirect::afterProjectAction($project, $request, ['success' => 'Risk '.$data['status'].'. Health is now '.$health.'.']);
            }
            $this->activity->logAndScheduleAi(auth()->id(), 'risk_updated', $project, $risk, 'Risk status: '.$data['status']);
        }

        return ProjectTabRedirect::afterProjectAction($project, $request, ['success' => 'Status updated.']);
    }

    public function approve(Request $request, ProjectRisk $risk)
    {
        $this->ensureRiskAccess($risk);
        $project = $risk->project;
        $user = auth()->user();

        if (! $project || ! $this->approvals->canApprove($user, $project)) {
            abort(403, 'Only Admin or Project Manager can approve risk resolution.');
        }

        if (! $risk->isPendingApproval()) {
            return ProjectTabRedirect::afterProjectAction($project, $request, ['warning' => 'This risk is not waiting for approval.']);
        }

        $note = $request->input('approval_note');
        $this->approvals->approveRisk($risk, $user, $note);
        $this->notifications->clearActiveRiskAlertsForProject($project);
        $health = $this->activity->logAndRefreshHealth(auth()->id(), 'risk_resolved', $project, $risk, 'Risk resolve approved');

        return ProjectTabRedirect::afterProjectAction($project, $request, [
            'success' => 'Risk resolve approved. Health is now '.$health.'.',
        ]);
    }

    public function reject(Request $request, ProjectRisk $risk)
    {
        $this->ensureRiskAccess($risk);
        $project = $risk->project;
        $user = auth()->user();

        if (! $project || ! $this->approvals->canApprove($user, $project)) {
            abort(403, 'Only Admin or Project Manager can reject risk resolution.');
        }

        if (! $risk->isPendingApproval()) {
            return ProjectTabRedirect::afterProjectAction($project, $request, ['warning' => 'This risk is not waiting for approval.']);
        }

        $note = $request->input('approval_note');
        $this->approvals->rejectRisk($risk, $user, $note);
        $this->activity->log(auth()->id(), 'risk_resolve_rejected', $risk, 'Risk resolve rejected');

        return ProjectTabRedirect::afterProjectAction($project, $request, [
            'success' => 'Risk resolve rejected. Risk remains open.',
        ]);
    }
}
