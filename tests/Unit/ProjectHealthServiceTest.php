<?php

namespace Tests\Unit;

use App\Models\Project;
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
}