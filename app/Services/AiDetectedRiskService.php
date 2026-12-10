<?php

namespace App\Services;

use App\Models\Project;
use App\Models\ProjectRisk;
use App\Models\ProjectStage;
use App\Support\PmoConstants;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AiDetectedRiskService
{
    public const MIN_RISKS_PER_STAGE = 5;

    public function enabled(): bool
    {
        return filter_var(config('services.groq.auto_create_risks', true), FILTER_VALIDATE_BOOL);
    }

    /**
     * On project create, seed at least five AI risks for every delivery stage.
     * Risks are stored now and shown stage-wise as the project moves.
     *
     * @param  array<string, mixed>  $aiData
     * @return array{created: int, error: ?string}
     */
    public function createStagePlanFromIntake(Project $project, array $aiData, int $analysisRunId): array
    {
        if (! $this->enabled()) {
            return ['created' => 0, 'error' => null];
        }

        $project->load(['stages', 'risks']);
        if ($project->stages->isEmpty()) {
            return ['created' => 0, 'error' => null];
        }

        $byStage = $this->groupRiskIdeasByStage($project, $aiData);
        $created = 0;

        try {
            foreach ($project->stages->sortBy('sort_order') as $stage) {
                $ideas = $byStage[(int) $stage->id] ?? [];
                $ideas = $this->ensureMinimumRiskIdeas($project, $stage, $ideas, self::MIN_RISKS_PER_STAGE);
                $created += $this->createFromSuggestions(
                    $project->fresh(['risks']),
                    array_map(function (array $item) use ($stage) {
                        $item['stage_name'] = $stage->name;
                        $item['project_stage_id'] = $stage->id;
                        $item['needed'] = true;

                        return $item;
                    }, $ideas),
                    $analysisRunId
                );
            }
        } catch (\Throwable $e) {
            Log::warning('AI stage risk seeding failed', ['project_id' => $project->id, 'message' => $e->getMessage()]);

            return ['created' => $created, 'error' => $e->getMessage()];
        }

        return ['created' => $created, 'error' => null];
    }

    /**
     * Completing a task or resolving a risk must not insert new risk rows.
     * Other runs may create a row only when the suggestion is a current problem.
     */
    public function shouldPersistRiskRecords(string $trigger): bool
    {
        if (! $this->enabled()) {
            return false;
        }

        if (in_array($trigger, ['risk_resolved', 'risk_updated', 'task_updated', 'task_created', 'task_completed'], true)) {
            return false;
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, string>  $changes
     * @return array{create: array<int, array<string, mixed>>, suggest: array<int, array<string, mixed>>}
     */
    public function outcomeForAnalysis(Project $project, array $data, array $changes, string $trigger, bool $isIntake): array
    {
        $suggestions = $this->collectSuggestions($data);
        if ($suggestions === [] && $this->shouldPersistRiskRecords($trigger)) {
            $suggestions = $this->inferFromAnalysis($project, $data, $changes);
        }
        if ($isIntake && trim((string) $project->description) === '') {
            $suggestions[] = [
                'title' => 'Project scope not documented',
                'reason' => 'No description was provided at creation; AI cannot fully assess intent or future risks.',
                'severity' => 'Medium',
                'type' => 'Risk',
                'mitigation_action' => 'Add a clear project description on the Overview tab.',
            ];
        }

        $split = $this->splitSuggestions($project, $suggestions);
        if (! $this->shouldPersistRiskRecords($trigger)) {
            return [
                'create' => [],
                'suggest' => array_values(array_merge($split['suggest'], $split['create'])),
            ];
        }

        return $split;
    }

    /**
     * @param  array<int, array<string, mixed>>  $suggestions
     * @return array{create: array<int, array<string, mixed>>, suggest: array<int, array<string, mixed>>}
     */
    public function splitSuggestions(Project $project, array $suggestions): array
    {
        $create = [];
        $suggest = [];
        foreach ($suggestions as $item) {
            if (! is_array($item)) {
                continue;
            }
            $title = trim((string) ($item['title'] ?? $item['risk'] ?? ''));
            if ($title === '') {
                continue;
            }
            $item['title'] = $title;
            if ($this->isNeededNow($project, $item)) {
                $create[] = $item;
            } else {
                $suggest[] = $item;
            }
        }

        return ['create' => $create, 'suggest' => $suggest];
    }

    /**
     * Create a register row only for a problem happening in the current phase.
     * Later-phase watch items (Testing, Review, Closure while still in Execution) stay suggestions.
     *
     * @param  array<string, mixed>  $item
     */
    public function isNeededNow(Project $project, array $item): bool
    {
        if (array_key_exists('needed', $item) && $item['needed'] !== null && ! filter_var($item['needed'], FILTER_VALIDATE_BOOL)) {
            return false;
        }

        $title = trim((string) ($item['title'] ?? ''));
        $reason = trim((string) ($item['reason'] ?? $item['description'] ?? ''));
        $blob = strtolower($title.' '.$reason);
        if ($title === '' || $this->isLaterPhaseWatchItem($project, $blob)) {
            return false;
        }

        return $this->hasCurrentDeliverySignal($blob);
    }

    /**
     * Turn advisory risk ideas into follow-up steps (shown in AI insights, not the risk register).
     *
     * @param  array<string, mixed>  $aiData
     * @param  array<int, string>  $actions
     * @return array<int, string>
     */
    public function mergeAdvisoryFollowUps(array $aiData, array $actions): array
    {
        foreach (['suggested_risks', 'future_risks'] as $key) {
            if (! is_array($aiData[$key] ?? null)) {
                continue;
            }
            foreach ($aiData[$key] as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $title = trim((string) ($item['title'] ?? $item['risk'] ?? ''));
                if ($title === '') {
                    continue;
                }
                $detail = trim((string) ($item['mitigation_action'] ?? $item['reason'] ?? ''));
                $line = 'Next step — '.$title;
                if ($detail !== '') {
                    $line .= ': '.$detail;
                }
                $actions[] = $line;
            }
        }

        return array_values(array_unique(array_filter($actions, fn ($a) => is_string($a) && trim($a) !== '')));
    }

    /**
     * @param  array<int, array<string, mixed>>  $suggestions
     */
    public function createFromSuggestions(Project $project, array $suggestions, int $analysisRunId): int
    {
        if (! $this->enabled() || $suggestions === []) {
            return 0;
        }

        $project->loadMissing(['risks', 'stages']);
        $knownTitles = $this->knownRiskTitleIndex($project);
        $created = 0;

        foreach ($suggestions as $item) {
            if (! is_array($item)) {
                continue;
            }

            $title = trim((string) ($item['title'] ?? ''));
            if ($title === '') {
                continue;
            }

            $normalized = $this->normalizeTitle($title);
            if (isset($knownTitles[$normalized])) {
                continue;
            }

            if ($this->matchesResolvedRisk($project, $normalized, $item)) {
                continue;
            }

            $severity = $this->normalizeSeverity((string) ($item['severity'] ?? 'Medium'));
            $type = in_array(($item['type'] ?? 'Risk'), ['Risk', 'Issue'], true) ? $item['type'] : 'Risk';
            $reason = trim((string) ($item['reason'] ?? $item['description'] ?? ''));

            ProjectRisk::create([
                'risk_code' => $this->nextRiskCode(),
                'project_id' => $project->id,
                'project_stage_id' => $this->resolveStageId($project, $item),
                'title' => Str::limit($title, 255),
                'description' => $reason !== '' ? $reason : 'Identified automatically by AI analysis (run #'.$analysisRunId.').',
                'type' => $type,
                'severity' => $severity,
                'status' => 'Open',
                'identified_date' => now()->toDateString(),
                'mitigation_action' => isset($item['mitigation_action']) ? Str::limit((string) $item['mitigation_action'], 2000) : null,
                'ai_suggested' => true,
            ]);

            $knownTitles[$normalized] = 'open';
            $created++;
        }

        return $created;
    }

    /**
     * @param  iterable<int, array<string, mixed>>  $alerts
     * @return array<int, array<string, mixed>>
     */
    public function suggestionsFromAlerts(Project $project, iterable $alerts): array
    {
        $out = [];
        foreach ($alerts as $alert) {
            if (! is_array($alert)) {
                continue;
            }
            if ((int) ($alert['project_id'] ?? 0) !== $project->id) {
                continue;
            }
            $issue = trim((string) ($alert['issue'] ?? ''));
            $typeLabel = trim((string) ($alert['type'] ?? 'Issue'));
            $title = Str::limit($issue !== '' ? $issue : $typeLabel, 120);
            $normalized = $this->normalizeTitle($title);
            if (isset($this->knownRiskTitleIndex($project)[$normalized])) {
                continue;
            }
            $out[] = [
                'title' => $title,
                'reason' => $issue !== '' ? $issue : $typeLabel,
                'severity' => $alert['severity'] ?? 'Medium',
                'type' => 'Issue',
                'mitigation_action' => $alert['recommended_action'] ?? null,
            ];
        }

        return $out;
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, string>  $changesDetected
     * @return array<int, array<string, mixed>>
     */
    public function inferFromAnalysis(Project $project, array $data, array $changesDetected): array
    {
        $suggestions = [];
        $known = $this->knownRiskTitleIndex($project);

        $budgetTitle = 'Budget utilization elevated';
        $budgetNorm = $this->normalizeTitle($budgetTitle);
        if (! isset($known[$budgetNorm])
            && (float) $project->budgetUtilization() >= (float) config('services.groq.risk_budget_threshold', 85)) {
            $suggestions[] = [
                'title' => $budgetTitle,
                'reason' => 'Actual spend is at '.$project->budgetUtilization().'% of the estimated budget. This is a current budget utilization problem.',
                'severity' => $project->budgetUtilization() >= 100 ? 'High' : 'Medium',
                'type' => 'Risk',
                'mitigation_action' => 'Review expense breakdown and adjust forecast or scope.',
            ];
        }

        $blockedTasks = $project->tasks->where('status', 'Blocked')->count();
        $blockedTitle = 'Deadline compression due to blocked tasks';
        if ($blockedTasks > 0 && ! isset($known[$this->normalizeTitle($blockedTitle)])) {
            $suggestions[] = [
                'title' => $blockedTitle,
                'reason' => $blockedTasks.' task(s) are blocked, which may delay delivery.',
                'severity' => 'High',
                'type' => 'Issue',
                'mitigation_action' => 'Resolve blockers and re-sequence work.',
            ];
        }

        return $suggestions;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<int, array<string, mixed>>
     */
    public function collectSuggestions(array $data): array
    {
        $suggestions = [];
        foreach (['suggested_risks', 'future_risks'] as $key) {
            if (! is_array($data[$key] ?? null)) {
                continue;
            }
            foreach ($data[$key] as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $title = trim((string) ($item['title'] ?? $item['risk'] ?? ''));
                if ($title === '') {
                    continue;
                }
                $suggestions[] = [
                    'title' => $title,
                    'reason' => trim((string) ($item['reason'] ?? $item['description'] ?? '')),
                    'severity' => $item['severity'] ?? 'Medium',
                    'type' => $item['type'] ?? 'Risk',
                    'mitigation_action' => $item['mitigation_action'] ?? null,
                    'needed' => $item['needed'] ?? null,
                    'stage_name' => $item['stage_name'] ?? null,
                    'project_stage_id' => $item['project_stage_id'] ?? null,
                ];
            }
        }

        $plans = is_array($data['stage_plans'] ?? null) ? $data['stage_plans'] : [];
        foreach ($plans as $plan) {
            if (! is_array($plan) || ! is_array($plan['risks'] ?? null)) {
                continue;
            }
            $stageName = trim((string) ($plan['stage_name'] ?? ''));
            foreach ($plan['risks'] as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $title = trim((string) ($item['title'] ?? $item['risk'] ?? ''));
                if ($title === '') {
                    continue;
                }
                $suggestions[] = [
                    'title' => $title,
                    'reason' => trim((string) ($item['reason'] ?? $item['description'] ?? '')),
                    'severity' => $item['severity'] ?? 'Medium',
                    'type' => $item['type'] ?? 'Risk',
                    'mitigation_action' => $item['mitigation_action'] ?? null,
                    'needed' => $item['needed'] ?? true,
                    'stage_name' => $stageName !== '' ? $stageName : ($item['stage_name'] ?? null),
                    'project_stage_id' => $item['project_stage_id'] ?? null,
                ];
            }
        }

        $seen = [];
        $unique = [];
        foreach ($suggestions as $item) {
            $norm = $this->normalizeTitle($item['title']);
            if ($norm === '' || isset($seen[$norm])) {
                continue;
            }
            $seen[$norm] = true;
            $unique[] = $item;
        }

        return $unique;
    }

    /**
     * @param  array<string, mixed>  $aiData
     * @return array<int, list<array<string, mixed>>>
     */
    protected function groupRiskIdeasByStage(Project $project, array $aiData): array
    {
        $grouped = [];
        foreach ($project->stages as $stage) {
            $grouped[(int) $stage->id] = [];
        }

        foreach ($this->collectSuggestions($aiData) as $item) {
            $stage = null;
            if (! empty($item['project_stage_id'])) {
                $stage = $project->stages->firstWhere('id', (int) $item['project_stage_id']);
            }
            if (! $stage) {
                $stage = $this->matchStage($project, (string) ($item['stage_name'] ?? ''));
            }
            if (! $stage) {
                continue;
            }
            $grouped[(int) $stage->id][] = $item;
        }

        return $grouped;
    }

    /**
     * @param  list<array<string, mixed>>  $ideas
     * @return list<array<string, mixed>>
     */
    protected function ensureMinimumRiskIdeas(Project $project, ProjectStage $stage, array $ideas, int $minimum): array
    {
        $seen = [];
        $unique = [];
        foreach ($ideas as $item) {
            $title = trim((string) ($item['title'] ?? ''));
            if ($title === '') {
                continue;
            }
            $key = $this->normalizeTitle($title);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $unique[] = $item;
        }

        foreach ($this->fallbackRisksForStage($project, $stage) as $fallback) {
            if (count($unique) >= $minimum) {
                break;
            }
            $key = $this->normalizeTitle($fallback['title']);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $unique[] = $fallback;
        }

        return array_slice($unique, 0, max($minimum, count($unique)));
    }

    /**
     * @return list<array{title: string, reason: string, severity: string, type: string, mitigation_action: string}>
     */
    protected function fallbackRisksForStage(Project $project, ProjectStage $stage): array
    {
        $name = $stage->name;
        $projectName = $project->name;

        return [
            [
                'title' => "Unclear {$name} scope for {$projectName}",
                'reason' => "{$name} may start without a shared definition of done.",
                'severity' => 'Medium',
                'type' => 'Risk',
                'mitigation_action' => "Agree {$name} scope and exit criteria with stakeholders.",
            ],
            [
                'title' => "{$name} owner or capacity gap",
                'reason' => "Work in {$name} may stall if owners or time are missing.",
                'severity' => 'High',
                'type' => 'Risk',
                'mitigation_action' => "Assign a stage owner and confirm capacity for {$name}.",
            ],
            [
                'title' => "Late decisions blocking {$name}",
                'reason' => "Approvals or decisions may arrive too late for {$name}.",
                'severity' => 'Medium',
                'type' => 'Risk',
                'mitigation_action' => "Book decision points early in {$name}.",
            ],
            [
                'title' => "Hidden dependencies in {$name}",
                'reason' => "{$name} may depend on other teams or systems that are not listed yet.",
                'severity' => 'Medium',
                'type' => 'Risk',
                'mitigation_action' => "Map dependencies before deep work in {$name}.",
            ],
            [
                'title' => "Quality or rework risk in {$name}",
                'reason' => "Rushing {$name} can create rework later.",
                'severity' => 'Medium',
                'type' => 'Risk',
                'mitigation_action' => "Use a short quality checklist before leaving {$name}.",
            ],
            [
                'title' => "Stakeholder alignment risk in {$name}",
                'reason' => "Misaligned expectations during {$name} can delay the next phase.",
                'severity' => 'Low',
                'type' => 'Risk',
                'mitigation_action' => "Share a short {$name} status update with stakeholders.",
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $item
     */
    protected function resolveStageId(Project $project, array $item): ?int
    {
        if (! empty($item['project_stage_id'])) {
            $id = (int) $item['project_stage_id'];
            if ($project->stages->firstWhere('id', $id) || $project->stages()->whereKey($id)->exists()) {
                return $id;
            }
        }

        $stage = $this->matchStage($project, (string) ($item['stage_name'] ?? ''));

        return $stage?->id;
    }

    protected function matchStage(Project $project, string $stageName): ?ProjectStage
    {
        $stageName = trim($stageName);
        if ($stageName === '') {
            return null;
        }

        $project->loadMissing('stages');

        return $project->stages->first(fn ($s) => Str::lower($s->name) === Str::lower($stageName));
    }

    public function isLaterPhaseWatchItem(Project $project, string $blob): bool
    {
        $blob = strtolower($blob);
        foreach ($this->laterPhaseNames($project) as $name) {
            $lower = strtolower($name);
            if ($lower !== '' && str_contains($blob, $lower)) {
                return true;
            }
            foreach (preg_split('/[^a-z0-9]+/', $lower) ?: [] as $word) {
                if (in_array($word, ['testing', 'uat', 'closure', 'closing', 'monitoring'], true) && str_contains($blob, $word)) {
                    return true;
                }
            }
        }

        $current = strtolower((string) $project->current_stage);
        $stillBeforeTest = ! str_contains($current, 'test')
            && ! str_contains($current, 'review')
            && ! str_contains($current, 'closure')
            && ! str_contains($current, 'closing')
            && ! str_contains($current, 'monitor');
        if ($stillBeforeTest) {
            foreach (['testing', 'test phase', 'uat', 'user acceptance', 'closure', 'closing stage', 'defect leakage', 'sign-off', 'sign off'] as $word) {
                if (str_contains($blob, $word)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    protected function laterPhaseNames(Project $project): array
    {
        $project->loadMissing('stages');
        $current = strtolower(trim((string) $project->current_stage));
        $names = [];
        $passed = $current === '';
        foreach ($project->stages->sortBy('sort_order') as $stage) {
            $name = trim((string) $stage->name);
            if (! $passed) {
                if (strtolower($name) === $current) {
                    $passed = true;
                }
                continue;
            }
            if ($name !== '') {
                $names[] = $name;
            }
        }

        return $names;
    }

    protected function hasCurrentDeliverySignal(string $blob): bool
    {
        foreach (['blocked', 'blocker', 'overdue', 'overrun', 'over budget', 'budget utilization', 'missed deadline', 'behind schedule', 'cannot proceed'] as $word) {
            if (str_contains($blob, $word)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, string>
     */
    public function riskContextForProject(Project $project): array
    {
        $project->loadMissing('risks');

        return [
            'active_risks' => $project->risks->filter->isOpen()->map(fn (ProjectRisk $r) => [
                'code' => $r->risk_code,
                'title' => $r->title,
                'severity' => $r->severity,
                'status' => $r->status,
                'ai_suggested' => $r->ai_suggested,
            ])->values()->all(),
            'resolved_risks' => $project->risks->filter(fn (ProjectRisk $r) => in_array($r->status, ['Resolved', 'Closed'], true))
                ->map(fn (ProjectRisk $r) => [
                    'code' => $r->risk_code,
                    'title' => $r->title,
                    'severity' => $r->severity,
                    'status' => $r->status,
                    'resolved_at' => $r->updated_at?->toDateString(),
                ])->values()->all(),
        ];
    }

    protected function matchesResolvedRisk(Project $project, string $normalizedTitle, array $item): bool
    {
        foreach ($project->risks as $risk) {
            if (! in_array($risk->status, ['Resolved', 'Closed'], true)) {
                continue;
            }
            if ($this->normalizeTitle($risk->title) === $normalizedTitle) {
                return true;
            }
        }

        return false;
    }

    protected function knownRiskTitleIndex(Project $project): array
    {
        $index = [];
        foreach ($project->risks as $risk) {
            $norm = $this->normalizeTitle($risk->title);
            if ($risk->isOpen()) {
                $index[$norm] = 'open';
            } elseif (in_array($risk->status, ['Resolved', 'Closed'], true)) {
                $index[$norm] = 'resolved';
            }
        }

        return $index;
    }

    protected function normalizeTitle(string $title): string
    {
        $title = strtolower(preg_replace('/\s+/', ' ', trim($title)) ?? '');

        return preg_replace('/[^\w\s]/', '', $title) ?? $title;
    }

    protected function normalizeSeverity(string $severity): string
    {
        $severity = ucfirst(strtolower(trim($severity)));
        if (! in_array($severity, PmoConstants::RISK_SEVERITY, true)) {
            return 'Medium';
        }

        return $severity;
    }

    protected function nextRiskCode(): string
    {
        $next = ProjectRisk::withTrashed()->count() + 1;

        return 'RISK-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}