<?php

namespace App\Services;

use App\Models\PmoNotification;
use App\Models\Project;
use App\Models\ProjectStage;
use App\Models\User;
use App\Support\PmoConstants;
use Illuminate\Support\Facades\Cache;

class NotificationService
{
    public function notifyUsers(iterable $users, array $data): void
    {
        foreach ($users as $user) {
            $this->notifyUser($user, $data);
        }
    }

    public function notifyUser(User|int $user, array $data): void
    {
        $userId = $user instanceof User ? $user->id : $user;
        $dedupe = $data['dedupe_key'] ?? null;

        if ($dedupe) {
            $exists = PmoNotification::where('user_id', $userId)
                ->where('dedupe_key', $dedupe)
                ->where('is_read', false)
                ->exists();
            if ($exists) {
                return;
            }
        }

        PmoNotification::create([
            'user_id' => $userId,
            'project_id' => $data['project_id'] ?? null,
            'type' => $data['type'] ?? 'alert',
            'severity' => $data['severity'] ?? 'Medium',
            'title' => $data['title'],
            'message' => $data['message'],
            'current_stage' => $data['current_stage'] ?? null,
            'recommended_action' => $data['recommended_action'] ?? null,
            'dedupe_key' => $dedupe,
        ]);
    }

    /**
     * Immediate alert when a delivery stage is edited; AI insight is appended when analysis finishes.
     */
    public function notifyStageChange(
        Project $project,
        ProjectStage $stage,
        array $meta = [],
    ): string {
        $dedupeKey = 'stage_change_ai_'.$project->id.'_'.now()->format('YmdHis');
        Cache::put('pmo_stage_change_dedupe:'.$project->id, $dedupeKey, now()->addMinutes(45));

        $prevStatus = $meta['previous_status'] ?? null;
        $prevProgress = $meta['previous_progress'] ?? null;

        $lines = [
            sprintf(
                '%s — stage "%s" is now %s at %s%%.',
                $project->project_code,
                $stage->name,
                $stage->status,
                number_format((float) $stage->progress, 1)
            ),
        ];
        if ($prevStatus !== null && $prevStatus !== $stage->status) {
            $lines[] = 'Previous status: '.$prevStatus.'.';
        }
        if ($prevProgress !== null && (float) $prevProgress !== (float) $stage->progress) {
            $lines[] = 'Previous progress: '.number_format((float) $prevProgress, 1).'%.';
        }
        $lines[] = 'Project current stage: '.$project->current_stage.'.';
        $lines[] = '';
        $lines[] = 'AI is reviewing this stage change…';

        $this->notifyProjectStakeholders($project, [
            'project_id' => $project->id,
            'type' => 'Stage Updated',
            'severity' => 'Medium',
            'title' => 'Stage changed: '.$stage->name.' — '.$project->name,
            'message' => implode("\n", $lines),
            'current_stage' => $project->current_stage,
            'recommended_action' => 'Watch for the AI note below this message in a moment, or open the project AI tab.',
            'dedupe_key' => $dedupeKey,
        ]);

        return $dedupeKey;
    }

    /**
     * Append Groq insight to the pending stage-change notification for all stakeholders.
     */
    public function appendAiInsightToStageChange(
        Project $project,
        string $aiMessage,
        ?string $recommendedAction = null,
    ): bool {
        $aiMessage = trim($aiMessage);
        if ($aiMessage === '') {
            return false;
        }

        $dedupeKey = Cache::get('pmo_stage_change_dedupe:'.$project->id);
        if (! is_string($dedupeKey) || $dedupeKey === '') {
            return false;
        }

        $notifications = PmoNotification::where('project_id', $project->id)
            ->where('dedupe_key', $dedupeKey)
            ->get();

        if ($notifications->isEmpty()) {
            return false;
        }

        foreach ($notifications as $notification) {
            $base = preg_replace('/\s*AI is reviewing this stage change…\s*$/u', '', (string) $notification->message);
            $base = trim($base);
            $combined = $base."\n\nAI insight: ".$aiMessage;
            if (mb_strlen($combined) > 2000) {
                $combined = mb_substr($combined, 0, 1997).'…';
            }

            $notification->update([
                'message' => $combined,
                'type' => 'Stage Updated (AI)',
                'recommended_action' => $recommendedAction ?? $notification->recommended_action,
            ]);
        }

        Cache::forget('pmo_stage_change_dedupe:'.$project->id);

        return true;
    }

    public function notifyProjectStakeholders(Project $project, array $data): void
    {
        $userIds = collect([$project->project_manager_id])
            ->merge($project->members()->pluck('user_id'))
            ->filter()
            ->unique();

        $admins = User::where('role', PmoConstants::ROLE_ADMIN)->pluck('id');
        $userIds = $userIds->merge($admins)->unique();

        foreach ($userIds as $uid) {
            $this->notifyUser((int) $uid, $data);
        }
    }

    public function clearActiveRiskAlertsForProject(Project $project): void
    {
        PmoNotification::where('project_id', $project->id)
            ->where('is_read', false)
            ->whereIn('type', ['AI Risk Detected', 'AI Alert'])
            ->update(['is_read' => true, 'read_at' => now()]);
    }

    /**
     * Mark open project notifications as read when delivery is finished.
     */
    public function acknowledgeAlertsForCompletedProject(Project $project): void
    {
        PmoNotification::where('project_id', $project->id)
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);
    }

    public function generateDeterministicAlerts(Project $project, SettingsService $settings): void
    {
        $thresholdDays = (int) $settings->get('deadline_warning_days', 7);
        $budgetWarn = (float) $settings->get('budget_warning_threshold', 85);
        $inactivityDays = (int) $settings->get('project_inactivity_days', 7);

        if ($project->planned_completion_date && $project->isActive()) {
            $days = now()->diffInDays($project->planned_completion_date, false);
            if ($days < 0) {
                $this->notifyProjectStakeholders($project, [
                    'project_id' => $project->id,
                    'type' => 'Deadline Passed',
                    'severity' => 'High',
                    'title' => 'Deadline passed: '.$project->name,
                    'message' => 'Project deadline has passed.',
                    'current_stage' => $project->current_stage,
                    'recommended_action' => 'Review remaining tasks and update the schedule.',
                    'dedupe_key' => 'deadline_passed_'.$project->id,
                ]);
            } elseif ($days <= $thresholdDays) {
                $this->notifyProjectStakeholders($project, [
                    'project_id' => $project->id,
                    'type' => 'Deadline Risk',
                    'severity' => 'Medium',
                    'title' => 'Deadline approaching: '.$project->name,
                    'message' => "Project deadline is in {$days} day(s).",
                    'current_stage' => $project->current_stage,
                    'recommended_action' => 'Prioritize critical path tasks.',
                    'dedupe_key' => 'deadline_warn_'.$project->id,
                ]);
            }
        }

        $util = $project->budgetUtilization();
        if ($util >= $budgetWarn) {
            $this->notifyProjectStakeholders($project, [
                'project_id' => $project->id,
                'type' => 'Budget Warning',
                'severity' => $util >= 100 ? 'High' : 'Medium',
                'title' => 'Budget alert: '.$project->name,
                'message' => "Budget utilization is at {$util}%.",
                'current_stage' => $project->current_stage,
                'recommended_action' => 'Review expenses and forecast completion cost.',
                'dedupe_key' => 'budget_'.$project->id,
            ]);
        }

        if ($project->last_project_update) {
            $since = $project->last_project_update->diffInDays(now());
            if ($since >= $inactivityDays) {
                $this->notifyProjectStakeholders($project, [
                    'project_id' => $project->id,
                    'type' => 'Inactivity',
                    'severity' => 'Low',
                    'title' => 'Project update needed: '.$project->name,
                    'message' => "No project update for {$since} days.",
                    'current_stage' => $project->current_stage,
                    'recommended_action' => 'Post a status update for stakeholders.',
                    'dedupe_key' => 'inactive_'.$project->id,
                ]);
            }
        }
    }
}