<?php

namespace App\Services;

use App\Models\Project;
use App\Models\ProjectStage;
use App\Models\Task;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AiTaskGenerationService
{
    public const MIN_TASKS_PER_STAGE = 5;

    public function __construct(private ProjectProgressService $progress) {}

    /**
     * On project create, seed at least five AI tasks for every delivery stage.
     *
     * @param  array<string, mixed>  $aiData
     * @return array{created: int, skipped: int, error: ?string}
     */
    public function createTasksFromIntake(Project $project, array $aiData): array
    {
        $project->load(['stages', 'tasks']);
        if ($project->stages->isEmpty()) {
            return ['created' => 0, 'skipped' => 0, 'error' => null];
        }

        $byStage = $this->groupTaskIdeasByStage($project, $aiData);
        $existingTitles = $project->tasks->map(fn (Task $t) => Str::lower(trim($t->title)))->all();
        $created = 0;
        $skipped = 0;

        try {
            foreach ($project->stages->sortBy('sort_order') as $stage) {
                $ideas = $byStage[(int) $stage->id] ?? [];
                $ideas = $this->ensureMinimumIdeas($project, $stage, $ideas, self::MIN_TASKS_PER_STAGE);

                foreach ($ideas as $item) {
                    $title = trim((string) ($item['title'] ?? ''));
                    if ($title === '') {
                        continue;
                    }
                    $key = Str::lower($title);
                    if (in_array($key, $existingTitles, true)) {
                        $skipped++;

                        continue;
                    }

                    $count = Task::withTrashed()->count() + 1;
                    Task::create([
                        'task_code' => 'TSK-'.str_pad((string) $count, 4, '0', STR_PAD_LEFT),
                        'project_id' => $project->id,
                        'project_stage_id' => $stage->id,
                        'title' => Str::limit($title, 255, ''),
                        'description' => isset($item['description']) ? Str::limit((string) $item['description'], 5000, '') : null,
                        'priority' => in_array($item['priority'] ?? '', ['Low', 'Medium', 'High', 'Critical'], true)
                            ? $item['priority']
                            : 'Medium',
                        'status' => 'Not Started',
                        'progress' => 0,
                        'weight' => max(1, min(100, (int) ($item['weight'] ?? 10))),
                    ]);

                    $existingTitles[] = $key;
                    $created++;
                }
            }

            if ($created > 0) {
                $this->progress->recalculate($project->fresh(['stages', 'tasks']));
            }
        } catch (\Throwable $e) {
            Log::warning('AI task generation failed', ['project_id' => $project->id, 'message' => $e->getMessage()]);

            return ['created' => $created, 'skipped' => $skipped, 'error' => $e->getMessage()];
        }

        return ['created' => $created, 'skipped' => $skipped, 'error' => null];
    }

    /**
     * @param  array<string, mixed>  $aiData
     * @return array<int, list<array<string, mixed>>>
     */
    protected function groupTaskIdeasByStage(Project $project, array $aiData): array
    {
        $grouped = [];
        foreach ($project->stages as $stage) {
            $grouped[(int) $stage->id] = [];
        }

        $plans = is_array($aiData['stage_plans'] ?? null) ? $aiData['stage_plans'] : [];
        foreach ($plans as $plan) {
            if (! is_array($plan)) {
                continue;
            }
            $stage = $this->matchStage($project, (string) ($plan['stage_name'] ?? ''));
            if (! $stage || ! is_array($plan['tasks'] ?? null)) {
                continue;
            }
            foreach ($plan['tasks'] as $task) {
                if (is_array($task)) {
                    $grouped[(int) $stage->id][] = $task;
                }
            }
        }

        $flat = is_array($aiData['suggested_tasks'] ?? null) ? $aiData['suggested_tasks'] : [];
        foreach ($flat as $item) {
            if (! is_array($item)) {
                continue;
            }
            $stage = $this->matchStage($project, (string) ($item['stage_name'] ?? ''))
                ?? $project->stages->sortBy('sort_order')->first();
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
    protected function ensureMinimumIdeas(Project $project, ProjectStage $stage, array $ideas, int $minimum): array
    {
        $seen = [];
        $unique = [];
        foreach ($ideas as $item) {
            $title = trim((string) ($item['title'] ?? ''));
            if ($title === '') {
                continue;
            }
            $key = Str::lower($title);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $unique[] = $item;
        }

        foreach ($this->fallbackTasksForStage($project, $stage) as $fallback) {
            if (count($unique) >= $minimum) {
                break;
            }
            $key = Str::lower($fallback['title']);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $unique[] = $fallback;
        }

        return array_slice($unique, 0, max($minimum, count($unique)));
    }

    /**
     * @return list<array{title: string, description: string, priority: string, weight: int}>
     */
    protected function fallbackTasksForStage(Project $project, ProjectStage $stage): array
    {
        $name = $stage->name;
        $projectName = $project->name;

        return [
            [
                'title' => "Define {$name} goals for {$projectName}",
                'description' => "Clarify what must be true when {$name} is complete.",
                'priority' => 'High',
                'weight' => 12,
            ],
            [
                'title' => "List {$name} deliverables and owners",
                'description' => "Name the outputs and who is accountable in {$name}.",
                'priority' => 'High',
                'weight' => 12,
            ],
            [
                'title' => "Identify {$name} dependencies and blockers",
                'description' => "Capture waits, approvals, and external inputs for {$name}.",
                'priority' => 'Medium',
                'weight' => 10,
            ],
            [
                'title' => "Review {$name} timeline and effort",
                'description' => "Check dates and capacity needed to finish {$name}.",
                'priority' => 'Medium',
                'weight' => 10,
            ],
            [
                'title' => "Confirm {$name} exit checklist",
                'description' => "Agree the gate criteria before leaving {$name}.",
                'priority' => 'Medium',
                'weight' => 10,
            ],
            [
                'title' => "Document {$name} decisions and notes",
                'description' => "Keep a short record of decisions made during {$name}.",
                'priority' => 'Low',
                'weight' => 8,
            ],
        ];
    }

    protected function matchStage(Project $project, string $stageName): ?ProjectStage
    {
        $stageName = trim($stageName);
        if ($stageName === '') {
            return null;
        }

        return $project->stages->first(fn ($s) => Str::lower($s->name) === Str::lower($stageName));
    }
}
