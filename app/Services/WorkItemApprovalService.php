<?php

namespace App\Services;

use App\Models\Project;
use App\Models\ProjectRisk;
use App\Models\Task;
use App\Models\User;
use App\Support\PmoConstants;

class WorkItemApprovalService
{
    public function __construct(private NotificationService $notifications) {}

    /**
     * Team members need Admin/PM approval before completion counts.
     * Administrators and project managers complete/resolve directly.
     */
    public function needsApproval(User $user): bool
    {
        return ! $user->isProjectManager();
    }

    public function canApprove(User $user, Project $project): bool
    {
        if (! $project->userCanAccess($user)) {
            return false;
        }

        if ($user->isAdministrator()) {
            return true;
        }

        if ((int) $project->project_manager_id === (int) $user->id) {
            return true;
        }

        $slug = $user->assignedRole?->slug ?? $user->role;

        return $slug === PmoConstants::ROLE_PM;
    }

    public function markTaskPendingApproval(Task $task, User $requester): Task
    {
        $task->update([
            'approval_previous_status' => $task->status !== 'In Review' ? $task->status : ($task->approval_previous_status ?: 'In Progress'),
            'status' => 'In Review',
            'approval_status' => 'pending',
            'completion_requested_by' => $requester->id,
            'completion_requested_at' => now(),
            'approved_by' => null,
            'approved_at' => null,
            'approval_note' => null,
        ]);

        $project = $task->project;
        if ($project) {
            $this->notifyApprovers($project, [
                'type' => 'Completion Approval',
                'severity' => 'Medium',
                'title' => 'Task needs approval: '.$task->title,
                'message' => $requester->name.' requested completion of '.$task->task_code.'. Progress will update after you approve.',
                'recommended_action' => 'Open the project Tasks tab and Approve or Reject.',
                'dedupe_key' => 'task_approval_'.$task->id.'_'.now()->format('YmdHi'),
            ]);
        }

        return $task->fresh();
    }

    public function markRiskPendingApproval(ProjectRisk $risk, User $requester): ProjectRisk
    {
        $risk->update([
            'approval_previous_status' => $risk->status !== 'Pending Approval'
                ? $risk->status
                : ($risk->approval_previous_status ?: 'Open'),
            'status' => 'Pending Approval',
            'approval_status' => 'pending',
            'completion_requested_by' => $requester->id,
            'completion_requested_at' => now(),
            'approved_by' => null,
            'approved_at' => null,
            'approval_note' => null,
        ]);

        $project = $risk->project;
        if ($project) {
            $this->notifyApprovers($project, [
                'type' => 'Completion Approval',
                'severity' => 'Medium',
                'title' => 'Risk resolve needs approval: '.$risk->title,
                'message' => $requester->name.' requested to resolve '.$risk->risk_code.'. Confirm before it is closed.',
                'recommended_action' => 'Open Budget & risks and Approve or Reject.',
                'dedupe_key' => 'risk_approval_'.$risk->id.'_'.now()->format('YmdHi'),
            ]);
        }

        return $risk->fresh();
    }

    public function approveTask(Task $task, User $approver, ?string $note = null): Task
    {
        $task->update([
            'status' => 'Completed',
            'progress' => 100,
            'approval_status' => 'approved',
            'approved_by' => $approver->id,
            'approved_at' => now(),
            'approval_note' => $note,
        ]);

        $this->notifyRequester($task->completion_requested_by, $task->project, [
            'type' => 'Completion Approved',
            'severity' => 'Low',
            'title' => 'Task approved: '.$task->title,
            'message' => $approver->name.' approved completion of '.$task->task_code.'. Project progress will update.',
            'recommended_action' => 'No further action needed on this task.',
            'dedupe_key' => 'task_approved_'.$task->id.'_'.$approver->id,
        ]);

        return $task->fresh();
    }

    public function rejectTask(Task $task, User $approver, ?string $note = null): Task
    {
        $restore = $task->approval_previous_status ?: 'In Progress';
        if ($restore === 'Completed' || $restore === 'In Review') {
            $restore = 'In Progress';
        }

        $task->update([
            'status' => $restore,
            'approval_status' => 'rejected',
            'approved_by' => $approver->id,
            'approved_at' => now(),
            'approval_note' => $note,
        ]);

        $this->notifyRequester($task->completion_requested_by, $task->project, [
            'type' => 'Completion Rejected',
            'severity' => 'Medium',
            'title' => 'Task completion rejected: '.$task->title,
            'message' => $approver->name.' rejected completion of '.$task->task_code.'.'.($note ? ' Note: '.$note : ''),
            'recommended_action' => 'Continue work and resubmit when ready.',
            'dedupe_key' => 'task_rejected_'.$task->id.'_'.$approver->id,
        ]);

        return $task->fresh();
    }

    public function approveRisk(ProjectRisk $risk, User $approver, ?string $note = null): ProjectRisk
    {
        $risk->update([
            'status' => 'Resolved',
            'approval_status' => 'approved',
            'approved_by' => $approver->id,
            'approved_at' => now(),
            'approval_note' => $note,
        ]);

        $this->notifyRequester($risk->completion_requested_by, $risk->project, [
            'type' => 'Completion Approved',
            'severity' => 'Low',
            'title' => 'Risk resolve approved: '.$risk->title,
            'message' => $approver->name.' approved resolving '.$risk->risk_code.'.',
            'recommended_action' => 'No further action needed on this risk.',
            'dedupe_key' => 'risk_approved_'.$risk->id.'_'.$approver->id,
        ]);

        return $risk->fresh();
    }

    public function rejectRisk(ProjectRisk $risk, User $approver, ?string $note = null): ProjectRisk
    {
        $restore = $risk->approval_previous_status ?: 'Open';
        if (in_array($restore, ['Resolved', 'Closed', 'Pending Approval'], true)) {
            $restore = 'Open';
        }

        $risk->update([
            'status' => $restore,
            'approval_status' => 'rejected',
            'approved_by' => $approver->id,
            'approved_at' => now(),
            'approval_note' => $note,
        ]);

        $this->notifyRequester($risk->completion_requested_by, $risk->project, [
            'type' => 'Completion Rejected',
            'severity' => 'Medium',
            'title' => 'Risk resolve rejected: '.$risk->title,
            'message' => $approver->name.' rejected resolving '.$risk->risk_code.'.'.($note ? ' Note: '.$note : ''),
            'recommended_action' => 'Continue mitigation and resubmit when ready.',
            'dedupe_key' => 'risk_rejected_'.$risk->id.'_'.$approver->id,
        ]);

        return $risk->fresh();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function notifyApprovers(Project $project, array $data): void
    {
        $userIds = collect();
        if ($project->project_manager_id) {
            $userIds->push((int) $project->project_manager_id);
        }
        $userIds = $userIds->merge(
            User::where('role', PmoConstants::ROLE_ADMIN)->pluck('id')
        )->merge(
            User::whereHas('assignedRole', fn ($q) => $q->where('slug', PmoConstants::ROLE_ADMIN))->pluck('id')
        )->filter()->unique();

        foreach ($userIds as $uid) {
            $this->notifications->notifyUser((int) $uid, array_merge($data, [
                'project_id' => $project->id,
                'current_stage' => $project->current_stage,
            ]));
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function notifyRequester(?int $userId, ?Project $project, array $data): void
    {
        if (! $userId || ! $project) {
            return;
        }

        $this->notifications->notifyUser($userId, array_merge($data, [
            'project_id' => $project->id,
            'current_stage' => $project->current_stage,
        ]));
    }
}