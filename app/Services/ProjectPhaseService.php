<?php

namespace App\Services;

use App\Models\Project;
use App\Models\ProjectStage;
use App\Models\Task;
use App\Services\NotificationService;
use Illuminate\Support\Str;

class ProjectPhaseService
{
    public function __construct(private NotificationService $notifications) {}

    public function syncProjectPhases(Project $project): void
    {
        $project->loadMissing(['stages', 'tasks', 'risks']);

        foreach ($project->stages as $stage) {
            $this->recalculateStageProgress($stage, $project);
        }

        $current = $this->currentStage($project);
        if ($current) {
            $this->syncStageGate($project, $current);
        }

        $this->finalizeProjectIfDeliveryComplete($project->fresh(['stages', 'tasks']));
    }

    public function allStagesCompleted(Project $project): bool
    {
        $project->loadMissing('stages');
        $stages = $project->stages;
        if ($stages->isEmpty()) {
            return false;
        }

        return $stages->every(fn (ProjectStage $s) => $s->status === 'Completed' && (float) $s->progress >= 100);
    }

    /**
     * When every delivery stage is closed, sync project status, progress, health, and alerts.
     */
    public function finalizeProjectIfDeliveryComplete(Project $project): bool
    {
        if (! $this->allStagesCompleted($project)) {
            return false;
        }

        $wasActive = $project->isActive();
        $needsUpdate = $wasActive
            || (float) $project->progress < 100
            || ! in_array($project->project_health, ['On Track', 'Insufficient Data'], true);

        if (! $needsUpdate) {
            $this->notifications->acknowledgeAlertsForCompletedProject($project);

            return false;
        }

        $updates = [
            'status' => 'Completed',
            'progress' => 100,
            'project_health' => ($project->budgetUtilization() >= 100) ? 'Critical' : 'On Track',
            'actual_completion_date' => $project->actual_completion_date ?? now()->toDateString(),
            'last_project_update' => now(),
            'ai_analysis_pending' => false,
        ];

        $project->update($updates);
        $this->notifications->acknowledgeAlertsForCompletedProject($project->fresh());

        $lastStage = $project->stages->sortByDesc('sort_order')->first();
        if ($wasActive && $lastStage && $lastStage->resolvesAsTerminal()) {
            $this->notifications->notifyProjectStakeholders($project, [
                'project_id' => $project->id,
                'type' => 'Project Closed',
                'severity' => 'Low',
                'title' => $project->name.' — delivery complete',
                'message' => 'Your project has been successfully completed.',
                'current_stage' => $lastStage->name,
                'recommended_action' => 'Download the completion report and archive lessons learned.',
                'dedupe_key' => 'project_closed_'.$project->id,
            ]);
        }

        return true;
    }

    public function recalculateStageProgress(ProjectStage $stage, Project $project): void
    {
        $progress = $this->workProgressPercent($stage, $project);
        if ($progress === null) {
            return;
        }

        $updates = [
            'progress' => $progress,
        ];

        $isCurrent = $this->currentStage($project)?->id === $stage->id;
        if ($isCurrent && $stage->status === 'Not Started' && $progress > 0) {
            $updates['status'] = 'In Progress';
            $updates['actual_start_date'] = $stage->actual_start_date ?? now()->toDateString();
        }

        if ($stage->fill($updates)->isDirty()) {
            $stage->update($updates);
        }
    }

    /**
     * Each current-stage task and risk is one equal part of the stage bar.
     * A task contributes its progress. A risk contributes only when it is resolved.
     */
    public function workProgressPercent(ProjectStage $stage, Project $project): ?float
    {
        [$tasks, $risks] = $this->stageWorkItems($stage, $project);
        $units = $tasks->count() + $risks->count();
        if ($units === 0) {
            return null;
        }

        $done = 0.0;
        foreach ($tasks as $task) {
            $done += $task->status === 'Completed' ? 1 : ((float) $task->progress / 100);
        }
        foreach ($risks as $risk) {
            if (in_array($risk->status, ['Resolved', 'Closed'], true)) {
                $done += 1;
            }
        }

        return round(min(100, max(0, ($done / $units) * 100)), 2);
    }

    public function stageWorkIsComplete(ProjectStage $stage, Project $project): bool
    {
        if (filled($stage->blockers)) {
            return false;
        }

        [$tasks, $risks] = $this->stageWorkItems($stage, $project);
        if ($tasks->isEmpty() && $risks->isEmpty()) {
            return false;
        }

        if ($tasks->isNotEmpty() && ! $tasks->every(fn (Task $t) => $t->status === 'Completed')) {
            return false;
        }

        if ($risks->isNotEmpty() && ! $risks->every(fn ($r) => in_array($r->status, ['Resolved', 'Closed'], true))) {
            return false;
        }

        return true;
    }

    public function stageMeetsCompletionCriteria(ProjectStage $stage, Project $project): bool
    {
        return $this->stageWorkIsComplete($stage, $project);
    }

    /**
     * @return array{0: \Illuminate\Support\Collection, 1: \Illuminate\Support\Collection}
     */
    public function stageWorkItems(ProjectStage $stage, Project $project): array
    {
        $project->loadMissing(['tasks', 'risks']);

        return [
            $project->tasks->where('project_stage_id', $stage->id)->values(),
            $project->risks->where('project_stage_id', $stage->id)->values(),
        ];
    }

    public function syncStageGate(Project $project, ProjectStage $stage): void
    {
        if (! $this->stageWorkIsComplete($stage, $project)) {
            if ($stage->approval_status === 'pending') {
                $stage->update(['approval_status' => null]);
            }

            return;
        }

        if ($stage->approval_status === 'pending') {
            return;
        }

        $stage->update(['approval_status' => 'pending']);
        $next = $project->stages
            ->where('sort_order', '>', $stage->sort_order)
            ->sortBy('sort_order')
            ->first();
        $this->notifications->notifyProjectStakeholders($project, [
            'project_id' => $project->id,
            'type' => 'Stage Approval',
            'severity' => 'Medium',
            'title' => $stage->name.' is ready for approval',
            'message' => $next
                ? 'All tasks and risks in '.$stage->name.' are done. An administrator must approve before '.$next->name.' opens.'
                : 'All tasks and risks in '.$stage->name.' are done. An administrator must approve to close the project.',
            'current_stage' => $stage->name,
            'recommended_action' => 'An administrator opens the project and approves the stage.',
            'dedupe_key' => 'stage_gate_'.$project->id.'_'.$stage->id,
        ]);
    }

    public function approveStageGate(Project $project, ProjectStage $stage, \App\Models\User $admin): void
    {
        $project->loadMissing(['stages', 'tasks', 'risks']);
        $stage->update([
            'approval_status' => 'approved',
            'approved_by' => $admin->id,
            'approved_at' => now(),
        ]);
        $this->completeStageAndAdvance($project->fresh(['stages', 'tasks', 'risks']), $stage->fresh());
    }

    protected function completeStageAndAdvance(Project $project, ProjectStage $stage): void
    {
        if ($stage->status !== 'Completed') {
            $stage->update([
                'status' => 'Completed',
                'progress' => 100,
                'actual_completion_date' => $stage->actual_completion_date ?? now()->toDateString(),
            ]);
        }

        $next = $project->stages
            ->where('sort_order', '>', $stage->sort_order)
            ->sortBy('sort_order')
            ->first();

        if ($next) {
            if ($next->status === 'Not Started') {
                $next->update([
                    'status' => 'In Progress',
                    'actual_start_date' => $next->actual_start_date ?? now()->toDateString(),
                ]);
            }
            $project->update([
                'current_stage' => $next->name,
                'current_project_stage_id' => $next->id,
                'last_project_update' => now(),
            ]);
            $project->refresh();
            $this->syncProjectProgressFromCurrentStage($project);
            $this->syncProjectStatusFromCurrentStage($project);

            $this->notifications->notifyProjectStakeholders($project, [
                'project_id' => $project->id,
                'type' => 'Phase Ready',
                'severity' => 'Medium',
                'title' => $project->name.': ready for '.$next->name,
                'message' => $stage->name.' is complete. '.$next->name.' is now the active phase.',
                'current_stage' => $next->name,
                'recommended_action' => 'Review phase checklist and begin '.$next->name.' activities.',
                'dedupe_key' => 'phase_advance_'.$project->id.'_'.$next->id,
            ]);
        } elseif ($stage->resolvesAsTerminal() || $stage->sort_order === $project->stages->max('sort_order')) {
            if ($project->status !== 'Completed') {
                $project->update([
                    'status' => 'Completed',
                    'progress' => 100,
                    'actual_completion_date' => $project->actual_completion_date ?? now()->toDateString(),
                    'last_project_update' => now(),
                ]);
                $this->notifications->notifyProjectStakeholders($project->fresh(), [
                    'project_id' => $project->id,
                    'type' => 'Project Closed',
                    'severity' => 'Low',
                    'title' => $project->name.' — delivery complete',
                    'message' => 'Your project has been successfully completed.',
                    'current_stage' => $stage->name,
                    'recommended_action' => 'Download the completion report and archive lessons learned.',
                    'dedupe_key' => 'project_closed_'.$project->id,
                ]);
            }
        }
    }

    public function syncProjectProgressFromCurrentStage(Project $project): void
    {
        if ($project->manual_progress) {
            return;
        }

        $project->loadMissing('stages');
        $stages = $project->stages->sortBy('sort_order')->values();
        $current = $this->currentStage($project);
        if (! $current || $stages->isEmpty()) {
            return;
        }

        if ($project->status === 'Completed' || ($current->resolvesAsTerminal() && $current->status === 'Completed')) {
            $pct = 100;
        } else {
            $sum = 0.0;
            foreach ($stages as $stage) {
                if ((int) $stage->id === (int) $current->id) {
                    $sum += (float) $stage->progress;
                } elseif ($stage->sort_order < $current->sort_order) {
                    $sum += 100;
                }
            }
            $pct = $sum / $stages->count();
        }

        $project->update([
            'progress' => round(min(100, max(0, $pct)), 2),
            'last_project_update' => now(),
        ]);
    }

    public function syncProjectStatusFromCurrentStage(Project $project): void
    {
        if (in_array($project->status, ['Cancelled'], true)) {
            return;
        }

        $current = $this->currentStage($project);
        if (! $current) {
            return;
        }

        $mapped = (string) ($current->mapped_project_status ?? 'In Progress');
        if ($mapped === 'Complete') {
            $mapped = 'Completed';
        }

        if ($current->resolvesAsTerminal() && $current->status === 'Completed') {
            $mapped = 'Completed';
        }

        if (! in_array($mapped, \App\Support\PmoConstants::PROJECT_STATUSES, true)) {
            return;
        }

        if ($project->status !== $mapped) {
            $project->update([
                'status' => $mapped,
                'last_project_update' => now(),
            ]);
        }
    }

    public function setCurrentStage(Project $project, ProjectStage $stage): void
    {
        $project->update([
            'current_stage' => $stage->name,
            'current_project_stage_id' => $stage->id,
            'last_project_update' => now(),
        ]);
        $this->syncProjectProgressFromCurrentStage($project->fresh(['stages', 'tasks']));
        $this->syncProjectStatusFromCurrentStage($project->fresh(['stages', 'tasks']));
    }

    public function currentStage(Project $project): ?ProjectStage
    {
        if ($project->current_project_stage_id) {
            $byId = $project->stages->firstWhere('id', $project->current_project_stage_id);
            if ($byId) {
                return $byId;
            }
        }

        $byName = $project->stages->firstWhere('name', $project->current_stage);
        if ($byName) {
            return $byName;
        }

        return $project->stages->firstWhere('status', 'In Progress')
            ?? $project->stages->sortBy('sort_order')->firstWhere('status', '!=', 'Completed');
    }

  /**
   * @return array<string, mixed>
   */
    public function buildPhaseGuidance(Project $project): array
    {
        $project->loadMissing(['stages', 'tasks.assignee', 'risks']);

        if ($project->status === 'Completed' || $this->allStagesCompleted($project)) {
            return $this->buildCompletedProjectGuidance($project);
        }

        $current = $this->currentStage($project);
        $next = $current
            ? $project->stages->where('sort_order', '>', $current->sort_order)->sortBy('sort_order')->first()
            : null;

        $stageTasks = $current
            ? $project->tasks->where('project_stage_id', $current->id)
            : collect();

        $completedActivities = $stageTasks->where('status', 'Completed')->map(fn (Task $t) => $t->title)->values()->all();
        $pendingActivities = $stageTasks->whereNotIn('status', ['Completed'])->map(fn (Task $t) => [
            'id' => $t->id,
            'code' => $t->task_code,
            'title' => $t->title,
            'status' => $t->status,
            'due_date' => $t->due_date?->format('Y-m-d'),
            'assignee' => $t->assignee?->name,
            'blocker_reason' => $t->blocker_reason,
        ])->values()->all();

        $blockedTasks = $stageTasks->where('status', 'Blocked')->values();
        $openRisks = $this->openRisksForStage($project, $current)->values();

        $completionPct = $current ? (float) $current->progress : 0.0;
        $readyForNext = $current && $this->stageMeetsCompletionCriteria($current, $project);
        $onFinalStage = $current && ! $next;
        $isBlocked = $current && ! $onFinalStage && (
            $current->status === 'Blocked'
            || $blockedTasks->isNotEmpty()
            || filled($current->blockers)
        );
        if ($onFinalStage && (float) ($current->progress ?? 0) >= 100 && $current->status === 'Completed') {
            $isBlocked = false;
        }

        $playbookSteps = $this->buildPlaybookSteps($project, $current, $stageTasks, $next, $readyForNext, $openRisks);
        $phaseName = $current?->name ?? $project->current_stage;
        $headline = $next
            ? sprintf(
                'Complete %s (%s%%) to move to %s',
                $phaseName,
                number_format($completionPct, 0),
                $next->name
            )
            : sprintf('Complete %s (%s%%)', $phaseName, number_format($completionPct, 0));

        return [
            'headline' => $headline,
            'current_phase' => $phaseName,
            'current_phase_status' => $current?->status ?? 'Unknown',
            'current_phase_progress_percent' => $completionPct,
            'is_current_phase_blocked' => $isBlocked,
            'next_phase' => $next?->name,
            'ready_for_next_phase' => $readyForNext,
            'phase_blockers' => $current && filled($current->blockers) ? [$current->blockers] : [],
            'blocked_tasks' => $blockedTasks->map(fn (Task $t) => [
                'id' => $t->id,
                'code' => $t->task_code,
                'title' => $t->title,
                'blocker_reason' => $t->blocker_reason,
            ])->values()->all(),
            'open_risks_to_resolve' => $openRisks->map(fn ($r) => [
                'id' => $r->id,
                'code' => $r->risk_code,
                'title' => $r->title,
                'severity' => $r->severity,
            ])->values()->all(),
            'completed_activities' => $completedActivities,
            'pending_activities' => $pendingActivities,
            'completion_criteria' => $this->completionCriteriaForStage($current),
            'playbook_steps' => $playbookSteps,
            'recommended_next_steps' => collect($playbookSteps)->pluck('text')->take(8)->all(),
            'priority_worklist' => $this->buildPriorityWorklist(
                $stageTasks->isNotEmpty() ? $stageTasks : $project->tasks->whereNotIn('status', ['Completed']),
                $openRisks,
                $stageTasks->isEmpty(),
            ),
            'potential_next_phase_risks' => $next ? $this->potentialRisksForPhase($next) : [],
            'how_to_move_forward' => $this->howToMoveForward($project, $current, $next, $readyForNext, $stageTasks),
        ];
    }

    /**
     * Plain steps for PMs — how to advance to the next delivery stage.
     *
     * @return list<string>
     */
    /**
     * @return array<string, mixed>
     */
    protected function buildCompletedProjectGuidance(Project $project): array
    {
        $last = $project->stages->sortByDesc('sort_order')->first();
        $phaseName = $last?->name ?? $project->current_stage;

        return [
            'headline' => 'Project closed — all delivery stages complete',
            'current_phase' => $phaseName,
            'current_phase_status' => 'Completed',
            'current_phase_progress_percent' => 100.0,
            'is_current_phase_blocked' => false,
            'is_project_complete' => true,
            'next_phase' => null,
            'ready_for_next_phase' => false,
            'phase_blockers' => [],
            'blocked_tasks' => [],
            'open_risks_to_resolve' => [],
            'completed_activities' => [],
            'pending_activities' => [],
            'completion_criteria' => [],
            'playbook_steps' => [[
                'step' => 1,
                'kind' => 'info',
                'text' => 'Delivery is finished. Use the completion report for sign-off and archive.',
            ]],
            'recommended_next_steps' => [],
            'priority_worklist' => $this->buildPriorityWorklist(collect(), collect(), false),
            'potential_next_phase_risks' => [],
            'how_to_move_forward' => [],
            'post_close_note' => 'All delivery stages are finished. No further phase work is required.',
        ];
    }

    protected function howToMoveForward(
        Project $project,
        ?ProjectStage $current,
        ?ProjectStage $next,
        bool $readyForNext,
        $stageTasks,
    ): array {
        $phaseName = $current?->name ?? $project->current_stage;
        $nextName = $next?->name ?? 'the next phase';

        if ($readyForNext && $next) {
            return [
                'All required work for '.$phaseName.' is complete.',
                'Open the Stages tab → Edit on '.$phaseName.' → set status to Completed and progress to 100%.',
                'The app sets '.$nextName.' to In Progress and updates Current stage on the project.',
                'Assign or complete tasks for '.$nextName.' using the Tasks tab.',
            ];
        }

        $steps = [];

        if ($stageTasks->isEmpty()) {
            $steps[] = 'Link work to this phase: Tasks tab → Edit a task → choose stage '.$phaseName.' (or create tasks from the Tasks menu for this project).';
        }

        $openInStage = $stageTasks->whereNotIn('status', ['Completed'])->count();
        if ($openInStage > 0) {
            $steps[] = 'Finish phase work: Tasks tab → mark each '.$phaseName.' task Done (Completed, 100% progress). Stage % is calculated from those tasks.';
        }

        $openRisks = $project->risks->filter(fn ($r) => $r->isOpen())->count();
        if ($openRisks > 0) {
            $steps[] = 'Reduce delivery risk: Budget & risks tab → Resolve risks that block '.$phaseName.'.';
        }

        if ($current && (filled($current->blockers) || $current->status === 'Blocked')) {
            $steps[] = 'Remove the block: Stages tab → Edit on '.$phaseName.' → clear Blockers, set status to In Progress.';
        }

        $steps[] = 'Meet the checklist under “Do this in order” (UAT, sign-off, quality gates, etc.).';
        $steps[] = 'When '.$phaseName.' shows 100% and no blockers, advance to '.$nextName.' via Stages → Edit (Completed), or the app updates automatically when all stage tasks are done.';

        return $steps;
    }

    /**
     * Prefer risks linked to the current stage; include unassigned open risks as fallback.
     *
     * @return \Illuminate\Support\Collection<int, \App\Models\ProjectRisk>
     */
    public function openRisksForStage(Project $project, ?ProjectStage $stage)
    {
        $open = $project->risks->filter(fn ($r) => $r->isOpen());
        if (! $stage) {
            return $open->values();
        }

        $forStage = $open->filter(fn ($r) => (int) ($r->project_stage_id ?? 0) === (int) $stage->id);
        if ($forStage->isNotEmpty()) {
            return $forStage->values();
        }

        return $open->filter(fn ($r) => empty($r->project_stage_id))->values();
    }

    /**
     * Risks by severity and tasks by urgency — for Analyze / stage views.
     *
     * @return array<string, mixed>
     */
    public function buildPriorityWorklist($stageTasks, $openRisks, bool $tasksFromWholeProject = false): array
    {
        $severityOrder = ['Critical', 'High', 'Medium', 'Low'];
        $risksByPriority = [];
        foreach ($severityOrder as $level) {
            $risksByPriority[$level] = [];
        }

        foreach ($openRisks->sortBy(fn ($r) => array_search($r->severity, $severityOrder, true) ?: 99) as $risk) {
            $sev = in_array($risk->severity, $severityOrder, true) ? $risk->severity : 'Medium';
            $risksByPriority[$sev][] = [
                'id' => $risk->id,
                'code' => $risk->risk_code,
                'title' => $risk->title,
                'severity' => $sev,
                'type' => $risk->type,
            ];
        }

        $taskRows = $stageTasks->whereNotIn('status', ['Completed'])->map(function (Task $task) {
            return [
                'id' => $task->id,
                'code' => $task->task_code,
                'title' => $task->title,
                'status' => $task->status,
                'priority' => $this->normalizeTaskPriority($task->priority),
                'due_date' => $task->due_date?->format('Y-m-d'),
                'is_overdue' => method_exists($task, 'isOverdue') ? $task->isOverdue() : false,
                'assignee' => $task->assignee?->name,
                'blocker_reason' => $task->blocker_reason,
                'sort_score' => $this->taskUrgencyScore($task),
            ];
        })->sortByDesc('sort_score')->values();

        $tasksByPriority = [
            'Blocked' => [],
            'Critical' => [],
            'High' => [],
            'Medium' => [],
            'Low' => [],
        ];

        foreach ($taskRows as $row) {
            if ($row['status'] === 'Blocked') {
                $tasksByPriority['Blocked'][] = $row;

                continue;
            }
            $p = $row['priority'];
            if (! isset($tasksByPriority[$p])) {
                $tasksByPriority['Medium'][] = $row;
            } else {
                $tasksByPriority[$p][] = $row;
            }
        }

        return [
            'risks_by_priority' => $risksByPriority,
            'tasks_by_priority' => $tasksByPriority,
            'risk_total' => $openRisks->count(),
            'task_total' => $taskRows->count(),
            'tasks_scope' => $tasksFromWholeProject ? 'all_open_project_tasks' : 'current_stage',
        ];
    }

    protected function normalizeTaskPriority(?string $priority): string
    {
        $p = ucfirst(strtolower(trim((string) $priority)));
        if (! in_array($p, ['Critical', 'High', 'Medium', 'Low'], true)) {
            return 'Medium';
        }

        return $p;
    }

    protected function taskUrgencyScore(Task $task): int
    {
        $score = $this->taskPriorityWeight($task->priority);
        if ($task->status === 'Blocked') {
            $score += 100;
        }
        if (method_exists($task, 'isOverdue') && $task->isOverdue()) {
            $score += 50;
        }
        if ($task->due_date) {
            $days = now()->startOfDay()->diffInDays($task->due_date, false);
            if ($days < 0) {
                $score += 40;
            } elseif ($days <= 7) {
                $score += 20;
            }
        }

        return $score;
    }

    protected function taskPriorityWeight(?string $priority): int
    {
        return match ($this->normalizeTaskPriority($priority)) {
            'Critical' => 40,
            'High' => 30,
            'Medium' => 20,
            'Low' => 10,
            default => 20,
        };
    }

    /**
     * Ordered, user-facing checklist to finish the current stage.
     *
     * @return list<array{step:int, kind:string, text:string, detail?:string}>
     */
    protected function buildPlaybookSteps(
        Project $project,
        ?ProjectStage $current,
        $stageTasks,
        ?ProjectStage $next,
        bool $readyForNext,
        $openRisks,
    ): array {
        if (! $current) {
            return [['step' => 1, 'kind' => 'info', 'text' => 'Set the active delivery stage and assign tasks to that phase.']];
        }

        $steps = [];
        $n = 1;

        if (filled($current->blockers)) {
            $steps[] = [
                'step' => $n++,
                'kind' => 'blocker',
                'text' => 'Clear the '.$current->name.' stage blocker',
                'detail' => $current->blockers,
            ];
        }

        if ($current->status === 'Blocked' && ! filled($current->blockers)) {
            $steps[] = [
                'step' => $n++,
                'kind' => 'blocker',
                'text' => 'Update '.$current->name.' stage status — remove blockers in the Stages tab',
                'detail' => 'Stage is marked Blocked at '.number_format((float) $current->progress, 0).'% progress.',
            ];
        }

        foreach ($openRisks->sortByDesc(fn ($r) => array_search($r->severity, ['Critical', 'High', 'Medium', 'Low'], true))->take(5) as $risk) {
            $steps[] = [
                'step' => $n++,
                'kind' => 'risk',
                'text' => 'Resolve risk ('.$risk->severity.'): '.$risk->title,
                'detail' => $risk->risk_code.' — use Budget & risks tab → Resolve',
            ];
        }

        foreach ($stageTasks->where('status', 'Blocked') as $task) {
            $steps[] = [
                'step' => $n++,
                'kind' => 'task',
                'text' => 'Unblock task: '.$task->title,
                'detail' => trim(($task->blocker_reason ?: '').' ('.$task->task_code.')') ?: $task->task_code,
            ];
        }

        foreach ($stageTasks->whereNotIn('status', ['Completed', 'Blocked'])->sortBy('due_date') as $task) {
            $steps[] = [
                'step' => $n++,
                'kind' => 'task',
                'text' => 'Complete task: '.$task->title,
                'detail' => $task->task_code.($task->due_date ? ' · due '.$task->due_date->format('Y-m-d') : ''),
            ];
            if ($n > 12) {
                break;
            }
        }

        foreach ($this->completionCriteriaForStage($current) as $criterion) {
            $steps[] = ['step' => $n++, 'kind' => 'criterion', 'text' => 'Verify: '.$criterion];
        }

        if ($readyForNext && $next) {
            $steps[] = [
                'step' => $n++,
                'kind' => 'gate',
                'text' => 'Wait for an administrator to approve '.$next->name,
                'detail' => 'All '.$current->name.' tasks and risks are done. The next stage stays closed until an admin approves.',
            ];
        } elseif ($next) {
            $remaining = max(0, 100 - (float) $current->progress);
            $steps[] = [
                'step' => $n++,
                'kind' => 'goal',
                'text' => 'Reach 100% on '.$current->name.' to unlock '.$next->name,
                'detail' => $remaining > 0 ? round($remaining).'% remaining on this stage.' : 'Finish open tasks and risks above.',
            ];
        }

        return $steps;
    }

  /**
   * @return list<string>
   */
    protected function completionCriteriaForStage(?ProjectStage $stage): array
    {
        if ($stage) {
            $criteria = $stage->completion_criteria;
            if (is_array($criteria) && $criteria !== []) {
                return array_values(array_filter(array_map('strval', $criteria)));
            }
            $stage->loadMissing('stageTemplate');
            $fromTemplate = $stage->stageTemplate?->completion_criteria;
            if (is_array($fromTemplate) && $fromTemplate !== []) {
                return array_values(array_filter(array_map('strval', $fromTemplate)));
            }
        }

        return ['All phase tasks marked completed', 'Stage progress at 100%', 'No documented blockers'];
    }

  /**
   * @return list<string>
   */
    protected function recommendedSteps(?ProjectStage $current, $stageTasks, bool $readyForNext, ?ProjectStage $next): array
    {
        if (! $current) {
            return ['Define project stages and assign work to the current phase.'];
        }

        if ($readyForNext && $next) {
            return [
                'Confirm '.$current->name.' completion criteria are satisfied.',
                'Obtain any required approvals for phase gate.',
                'Begin '.$next->name.' with its checklist and assigned resources.',
            ];
        }

        $steps = [];
        foreach ($stageTasks->whereNotIn('status', ['Completed'])->take(5) as $task) {
            $steps[] = 'Complete task: '.$task->title.($task->status === 'Blocked' ? ' (blocked — resolve first)' : '');
        }

        if (filled($current->blockers)) {
            $steps[] = 'Resolve phase blocker: '.Str::limit($current->blockers, 120);
        }

        if ($steps === []) {
            $steps[] = 'Add or complete tasks mapped to '.$current->name.' to advance progress.';
        }

        return $steps;
    }

  /**
   * @return list<string>
   */
    protected function potentialRisksForPhase(?ProjectStage $stage): array
    {
        if ($stage) {
            $stage->loadMissing('stageTemplate');
            $watch = $stage->stageTemplate?->watch_risks;
            if (is_array($watch) && $watch !== []) {
                return array_values(array_filter(array_map('strval', $watch)));
            }
        }

        return ['Unknown dependencies', 'Resource availability'];
    }
}