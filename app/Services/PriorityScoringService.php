<?php

namespace App\Services;

use App\Models\Project;
use App\Support\PmoConstants;

class PriorityScoringService
{
    public function __construct(private SettingsService $settings) {}

    public function score(Project $project, array $metrics): array
    {
        $weights = $this->settings->priorityWeights();
        $totalWeight = array_sum($weights) ?: 100;
        foreach ($weights as $k => $v) {
            $weights[$k] = ($v / $totalWeight) * 100;
        }

        $factors = [
            'deadline_urgency' => $this->deadlineScore($metrics),
            'progress_delay' => $this->progressDelayScore($metrics),
            'budget_risk' => $this->budgetScore($metrics),
            'blockers_issues' => $this->blockerScore($metrics),
            'dependency_impact' => $this->dependencyScore($metrics),
            'resource_availability' => $this->resourceScore($metrics),
            'business_importance' => $this->importanceScore($project),
        ];

        $score = 0;
        foreach ($weights as $key => $weight) {
            $score += ($factors[$key] ?? 0) * ($weight / 100);
        }

        $score = round($score, 2);

        return [
            'priority_score' => $score,
            'priority_class' => $this->classify($score),
            'breakdown' => $factors,
            'weights' => $weights,
        ];
    }

    private function deadlineScore(array $m): float
    {
        if ($m['days_remaining'] === null) {
            return 30;
        }
        if ($m['days_overdue'] > 0) {
            return 100;
        }
        if ($m['days_remaining'] <= 5) {
            return 95;
        }
        if ($m['days_remaining'] <= 14) {
            return 75;
        }
        if ($m['days_remaining'] <= 30) {
            return 50;
        }

        return 20;
    }

    private function progressDelayScore(array $m): float
    {
        $planned = $m['planned_progress_percent'];
        $actual = $m['progress_percent'];
        if ($planned === null) {
            return 40;
        }
        $gap = $planned - $actual;
        if ($gap >= 25) {
            return 100;
        }
        if ($gap >= 15) {
            return 80;
        }
        if ($gap >= 5) {
            return 60;
        }

        return max(10, 40 - $gap);
    }

    private function budgetScore(array $m): float
    {
        $util = $m['budget_utilization_percent'];
        $progress = max(1, $m['progress_percent']);
        if ($util >= 100) {
            return 100;
        }
        if ($util > $progress + 20) {
            return 85;
        }
        if ($util > $progress + 10) {
            return 65;
        }

        return min(50, $util / 2);
    }

    private function blockerScore(array $m): float
    {
        $score = 0;
        $score += min(40, $m['blocked_tasks'] * 15);
        $score += min(30, $m['blocked_stages'] * 20);
        $score += min(30, $m['open_risks'] * 10);

        return min(100, $score);
    }

    private function dependencyScore(array $m): float
    {
        $blocked = (int) ($m['blocked_dependencies'] ?? 0);
        if ($blocked >= 2) {
            return 90;
        }
        if ($blocked === 1) {
            return 70;
        }

        return 15;
    }

    private function resourceScore(array $m): float
    {
        $hint = $m['resource_utilization_hint'];
        if ($hint === null) {
            return 50;
        }
        if ($hint >= 100) {
            return 85;
        }
        if ($hint < 30) {
            return 60;
        }

        return 25;
    }

    private function importanceScore(Project $project): float
    {
        return match ($project->business_importance) {
            'Critical' => 100,
            'High' => 80,
            'Medium' => 50,
            default => 25,
        };
    }

    public function classify(float $score): string
    {
        if ($score >= 80) {
            return 'Critical';
        }
        if ($score >= 60) {
            return 'High';
        }
        if ($score >= 40) {
            return 'Medium';
        }

        return 'Low';
    }
}