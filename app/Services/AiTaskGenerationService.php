<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class AiTaskGenerationService
{
    public function __construct(private ProjectProgressService $progress) {}

    /**
     * @param  array<string, mixed>  $aiData
     * @return array{created: int, skipped: int, error: ?string}
     */
    public function createTasksFromIntake(Project $project, array $aiData): array
    {
        $items = $aiData['suggested_tasks'] ?? [];
        if (! is_array($items) || $items === []) {
            return ['created' => 0, 'skipped' => 0, 'error' => null];
        }

        $project->load(['stages', 'tasks']);
        $currentStage = $project->stages->firstWhere('id', $project->current_project_stage_id)
            ?? $project->stages->sortBy('sort_order')->first();

        $existingTitles = $project->tasks->map(fn (Task $t) => Str::lower(trim($t->title)))->all();
        $created = 0;
        $skipped = 0;
        $maxTasks = 5;

        try {
            foreach (array_slice($items, 0, $maxTasks) as $item) {
                if (! is_array($item)) {
                    continue;
                }
                $title = trim((string) ($item['title'] ?? ''));
                if ($title === '') {
                    continue;
                }
                $key = Str::lower($title);
                if (in_array($key, $existingTitles, true)) {
                    $skipped++;

                    continue;
                }

                $stageId = $this->resolveStageId($project, $item, $currentStage?->id);
                $count = Task::withTrashed()->count() + 1;

                Task::create([
                    'task_code' => 'TSK-'.str_pad((string) $count, 4, '0', STR_PAD_LEFT),
                    'project_id' => $project->id,
                    'project_stage_id' => $stageId,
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
     * @param  array<string, mixed>  $item
     */
    protected function resolveStageId(Project $project, array $item, ?int $fallbackStageId): ?int
    {
        $stageName = trim((string) ($item['stage_name'] ?? ''));
        if ($stageName !== '') {
            $match = $project->stages->first(fn ($s) => Str::lower($s->name) === Str::lower($stageName));
            if ($match) {
                return (int) $match->id;
            }
        }

        return $fallbackStageId;
    }
}