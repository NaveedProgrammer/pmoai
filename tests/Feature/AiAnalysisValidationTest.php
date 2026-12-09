<?php

namespace Tests\Feature;

use App\Http\Controllers\AIAnalysisController;
use App\Services\AiDetectedRiskService;
use App\Services\GroqRateLimitService;
use App\Services\NotificationService;
use App\Services\PriorityScoringService;
use App\Services\ProjectHealthService;
use App\Services\ProjectMetricsService;
use App\Services\SettingsService;
use Tests\TestCase;

class AiAnalysisValidationTest extends TestCase
{
    public function test_rejects_unauthorized_project_ids_in_ai_response(): void
    {
        $controller = new AIAnalysisController(
            app(ProjectMetricsService::class),
            app(PriorityScoringService::class),
            app(SettingsService::class),
            app(NotificationService::class),
            app(AiDetectedRiskService::class),
            app(GroqRateLimitService::class),
            app(ProjectHealthService::class),
        );

        $reflection = new \ReflectionClass($controller);
        $method = $reflection->getMethod('validateAiResponse');
        $method->setAccessible(true);

        $result = $method->invoke($controller, [
            'projects' => [
                ['project_id' => 1, 'priority_rank' => 1],
                ['project_id' => 99, 'priority_rank' => 2],
            ],
        ], [1, 2]);

        $this->assertFalse($result['valid']);
    }

    public function test_complete_portfolio_response_fills_missing_projects(): void
    {
        $controller = new AIAnalysisController(
            app(ProjectMetricsService::class),
            app(PriorityScoringService::class),
            app(SettingsService::class),
            app(NotificationService::class),
            app(AiDetectedRiskService::class),
            app(GroqRateLimitService::class),
            app(ProjectHealthService::class),
        );

        $p1 = new \App\Models\Project(['id' => 1, 'name' => 'A', 'project_health' => 'On Track', 'current_stage' => 'Planning']);
        $p1->id = 1;
        $p2 = new \App\Models\Project(['id' => 2, 'name' => 'B', 'project_health' => 'At Risk', 'current_stage' => 'Execution']);
        $p2->id = 2;

        $reflection = new \ReflectionClass($controller);
        $method = $reflection->getMethod('completePortfolioAiResponse');
        $method->setAccessible(true);

        $data = $method->invoke($controller, [
            'projects' => [
                ['project_id' => 1, 'priority_rank' => 1, 'priority_score' => 80, 'project_health' => 'On Track',
                    'risk_level' => 'Medium', 'confidence' => 'High', 'analysis' => 'ok', 'priority_reason' => 'test',
                    'stage_analysis' => '', 'costing_analysis' => '', 'resource_analysis' => '', 'dependency_analysis' => '',
                    'recommended_actions' => [], 'missing_information' => [], 'requires_attention' => false],
            ],
            'executive_summary' => '',
        ], collect([$p1, $p2]), [
            1 => ['project_id' => 1, 'days_overdue' => 0, 'blocked_tasks' => 0, 'open_risks' => 0],
            2 => ['project_id' => 2, 'days_overdue' => 3, 'blocked_tasks' => 1, 'open_risks' => 2],
        ], [
            1 => ['priority_score' => 80],
            2 => ['priority_score' => 90],
        ]);

        $this->assertCount(2, $data['projects']);
        $ids = array_column($data['projects'], 'project_id');
        $this->assertContains(1, $ids);
        $this->assertContains(2, $ids);
        $this->assertSame(1, $data['projects'][0]['priority_rank']);
        $this->assertSame(2, $data['projects'][1]['priority_rank']);
    }

    public function test_normalize_portfolio_row_accepts_array_fields_from_ai(): void
    {
        $controller = new AIAnalysisController(
            app(ProjectMetricsService::class),
            app(PriorityScoringService::class),
            app(SettingsService::class),
            app(NotificationService::class),
            app(AiDetectedRiskService::class),
            app(GroqRateLimitService::class),
            app(ProjectHealthService::class),
        );

        $reflection = new \ReflectionClass($controller);
        $method = $reflection->getMethod('normalizePortfolioProjectRow');
        $method->setAccessible(true);

        $row = $method->invoke($controller, [
            'project_id' => 3,
            'project_health' => ['label' => 'Critical', 'reason' => 'Over budget'],
            'risk_level' => 'High',
            'priority_reason' => ['Budget overrun'],
            'analysis' => 'ok',
        ], null);

        $this->assertSame('Critical', $row['project_health']);
        $this->assertSame('Budget overrun', $row['priority_reason']);
    }

    public function test_risk_resolve_triggers_do_not_persist_new_risks(): void
    {
        $service = app(AiDetectedRiskService::class);
        $this->assertFalse($service->shouldPersistRiskRecords('risk_resolved'));
        $this->assertFalse($service->shouldPersistRiskRecords('risk_updated'));
        $this->assertTrue($service->shouldPersistRiskRecords('task_updated'));
    }
}