<?php

namespace Tests\Unit;

use App\Models\Project;
use App\Models\ProjectRisk;
use App\Models\Task;
use App\Services\ProjectHealthService;
use PHPUnit\Framework\TestCase;

class ProjectHealthServiceTest extends TestCase
{
    public function test_budget_at_or_above_plan_yields_critical_display_health(): void
    {
        $project = new Project([
            'estimated_budget' => 100000,
            'actual_cost' => 104840,
            'project_health' => 'On Track',
        ]);

        $service = new ProjectHealthService();

        $this->assertSame('Critical', $service->displayHealth($project));
    }

    public function test_under_plan_uses_stored_health(): void
    {
        $project = new Project([
            'estimated_budget' => 100000,
            'actual_cost' => 90000,
            'project_health' => 'On Track',
        ]);

        $service = new ProjectHealthService();

        $this->assertSame('On Track', $service->displayHealth($project));
    }

    public function test_clearing_risks_and_tasks_suggests_on_track(): void
    {
        $project = new Project([
            'status' => 'In Progress',
            'estimated_budget' => 1000,
            'actual_cost' => 100,
            'project_health' => 'At Risk',
        ]);
        $project->setRelation('tasks', collect([
            new Task(['status' => 'Completed']),
        ]));
        $project->setRelation('risks', collect([
            new ProjectRisk(['status' => 'Resolved', 'severity' => 'High']),
        ]));

        $this->assertSame('On Track', (new ProjectHealthService())->suggestedHealth($project));
    }

    public function test_open_critical_risk_suggests_critical(): void
    {
        $project = new Project([
            'status' => 'In Progress',
            'estimated_budget' => 1000,
            'actual_cost' => 100,
            'project_health' => 'On Track',
        ]);
        $project->setRelation('tasks', collect([
            new Task(['status' => 'In Progress']),
        ]));
        $project->setRelation('risks', collect([
            new ProjectRisk(['status' => 'Open', 'severity' => 'Critical']),
        ]));

        $this->assertSame('Critical', (new ProjectHealthService())->suggestedHealth($project));
    }

    public function test_cleared_risks_with_a_blocked_task_need_attention(): void
    {
        $project = new Project([
            'status' => 'In Progress',
            'estimated_budget' => 1000,
            'actual_cost' => 100,
            'project_health' => 'At Risk',
        ]);
        $project->setRelation('tasks', collect([
            new Task(['status' => 'Blocked']),
            new Task(['status' => 'In Progress']),
        ]));
        $project->setRelation('risks', collect([
            new ProjectRisk(['status' => 'Resolved', 'severity' => 'High']),
        ]));

        $this->assertSame('Needs Attention', (new ProjectHealthService())->suggestedHealth($project));
    }
}