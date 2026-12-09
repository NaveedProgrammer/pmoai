<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Task;

class ProjectProgressService
{
    public function __construct(private ProjectPhaseService $phases) {}

    public function recalculate(Project $project): void
    {
        $project = $project->fresh(['stages', 'tasks']);
        $this->phases->syncProjectPhases($project);

        if ($project->manual_progress) {
            return;
        }

        $allTasks = $project->tasks;
        if ($allTasks->isEmpty()) {
            return;
        }

        $totalWeight = (float) $allTasks->sum('weight');
        if ($totalWeight <= 0) {
            $progress = (float) $allTasks->avg('progress');
        } else {
            $weighted = 0;
            foreach ($allTasks as $task) {
                $weighted += ((float) $task->progress / 100) * (float) $task->weight;
            }
            $progress = ($weighted / $totalWeight) * 100;
        }

        $allTasksDone = $allTasks->every(fn (Task $t) => $t->status === 'Completed');
        if ($allTasksDone) {
            $progress = 100;
        }

        $project->update([
            'progress' => round(min(100, max(0, $progress)), 2),
            'last_project_update' => now(),
        ]);

        $this->phases->finalizeProjectIfDeliveryComplete($project->fresh(['stages', 'tasks']));
    }

    public function markAnalysisPending(Project $project): void
    {
        $project->update(['ai_analysis_pending' => true]);
    }
}