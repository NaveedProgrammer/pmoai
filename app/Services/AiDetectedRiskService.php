<?php

namespace App\Services;

use App\Models\Project;
use App\Models\ProjectRisk;
use App\Support\PmoConstants;
use Illuminate\Support\Str;

class AiDetectedRiskService
{
    public function enabled(): bool
    {
        return filter_var(config('services.groq.auto_create_risks', true), FILTER_VALIDATE_BOOL);
    }

    /**
     * After resolving or editing a risk, AI should advise only — not insert new risk rows.
     */
    public function shouldPersistRiskRecords(string $trigger): bool
    {
        if (! $this->enabled()) {
            return false;
        }

        if (in_array($trigger, ['risk_resolved', 'risk_updated'], true)) {
            return false;
        }

        return true;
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

        $project->loadMissing('risks');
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

        foreach ($changesDetected as $change) {
            if (! is_string($change) || trim($change) === '') {
                continue;
            }
            $lower = strtolower($change);
            if (! $this->looksLikeRiskSignal($lower)) {
                continue;
            }
            $title = Str::limit($change, 120);
            $norm = $this->normalizeTitle($title);
            if (isset($known[$norm])) {
                continue;
            }
            $suggestions[] = [
                'title' => $title,
                'reason' => 'Detected from recent project activity: '.$change,
                'severity' => str_contains($lower, 'block') || str_contains($lower, 'deadline') ? 'High' : 'Medium',
                'type' => 'Risk',
            ];
        }

        $budgetTitle = 'Budget utilization elevated';
        $budgetNorm = $this->normalizeTitle($budgetTitle);
        if (! isset($known[$budgetNorm])
            && (float) $project->budgetUtilization() >= (float) config('services.groq.risk_budget_threshold', 85)) {
            $suggestions[] = [
                'title' => $budgetTitle,
                'reason' => 'Actual spend is at '.$project->budgetUtilization().'% of the estimated budget.',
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

        if (in_array($data['risk_level'] ?? '', ['High', 'Critical'], true)
            && ! empty($data['priority_reason'])
            && ! isset($known[$this->normalizeTitle((string) $data['priority_reason'])])) {
            $suggestions[] = [
                'title' => Str::limit((string) $data['priority_reason'], 120),
                'reason' => (string) ($data['analysis'] ?? $data['priority_reason']),
                'severity' => ($data['risk_level'] === 'Critical') ? 'Critical' : 'High',
                'type' => 'Risk',
            ];
        }

        return $suggestions;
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

    protected function looksLikeRiskSignal(string $lower): bool
    {
        foreach (['block', 'delay', 'overdue', 'budget', 'dependency', 'resource', 'scope', 'quality', 'risk'] as $word) {
            if (str_contains($lower, $word)) {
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