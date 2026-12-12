<?php

namespace Tests\Feature;

use App\Http\Controllers\AIAnalysisController;
use App\Services\AiDetectedRiskService;
use App\Services\AiProviderService;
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
            app(AiProviderService::class),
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
            app(AiProviderService::class),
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
            app(AiProviderService::class),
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

    public function test_settings_can_switch_the_project_to_openai_gpt4o(): void
    {
        $user = \App\Models\User::where('email', 'admin@pmoai.com')->first();
        if (! $user) {
            $this->markTestSkipped('Demo admin is not seeded.');
        }

        $settings = app(\App\Services\SettingsService::class);
        $before = $settings->get('ai_provider');
        $beforeKey = $settings->get('openai_api_key');
        $groqModel = $settings->get('groq_model') ?: config('services.groq.model');
        $interval = (int) ($settings->get('ai_analysis_interval') ?: config('services.groq.analysis_interval', 60));

        try {
            $page = $this->actingAs($user)->get(route('settings.index'));
            $page->assertOk();
            $page->assertSee('name="ai_provider"', false);
            $page->assertSee('value="openai"', false);
            $page->assertSee('name="openai_api_key"', false);
            $page->assertSee('OpenAI API key');
            $page->assertSee('gpt-4o');

            $save = $this->actingAs($user)->put(route('settings.ai'), [
                'ai_provider' => 'openai',
                'groq_model' => $groqModel,
                'ai_analysis_interval' => $interval,
                'ai_auto_analysis' => ($settings->get('ai_auto_analysis') ?? '1') === '1' ? '1' : '0',
            ]);
            $save->assertRedirect();
            $save->assertSessionHas('success');

            $provider = app(\App\Services\AiProviderService::class);
            $this->assertTrue($provider->isOpenAi());
            $this->assertSame('gpt-4o', $provider->model());
            $this->assertSame('https://api.openai.com/v1', $provider->apiUrl());
            $this->assertSame('OPENAI_API_KEY', $provider->keyEnvName());
            $this->assertFalse($provider->usesGroqLimits());

            $saveKey = $this->actingAs($user)->put(route('settings.ai'), [
                'ai_provider' => 'openai',
                'groq_model' => $groqModel,
                'ai_analysis_interval' => $interval,
                'ai_auto_analysis' => ($settings->get('ai_auto_analysis') ?? '1') === '1' ? '1' : '0',
                'openai_api_key' => 'sk-test-settings-key-1234',
            ]);
            $saveKey->assertRedirect();
            $this->assertSame('sk-test-settings-key-1234', app(\App\Services\AiProviderService::class)->openAiKey());
        } finally {
            if ($before === null || $before === '') {
                \App\Models\Setting::where('key', 'ai_provider')->delete();
            } else {
                $settings->set('ai_provider', (string) $before, 'string', 'ai');
            }
            if ($beforeKey === null || $beforeKey === '') {
                \App\Models\Setting::where('key', 'openai_api_key')->delete();
            } else {
                $settings->set('openai_api_key', (string) $beforeKey, 'string', 'ai');
            }
            \Illuminate\Support\Facades\Cache::forget('pmo_settings');
        }
    }

    public function test_portfolio_dropdown_lists_every_project_by_name(): void
    {
        $user = \App\Models\User::where('email', 'admin@pmoai.com')->first();
        $portfolio = \App\Models\Portfolio::where('name', 'Digital Transformation')->with('projects')->first();
        if (! $user || ! $portfolio || $portfolio->projects->count() < 2) {
            $this->markTestSkipped('Digital Transformation does not have two projects.');
        }

        $page = $this->actingAs($user)->get(route('portfolios.index'));
        $page->assertOk();
        $page->assertDontSee('AI rank', false);
        foreach ($portfolio->projects as $project) {
            $page->assertSee('>'.$project->name.'</option>', false);
        }
    }

    public function test_project_overview_shows_selected_status_and_importance(): void
    {
        $user = \App\Models\User::where('email', 'admin@pmoai.com')->first();
        $project = \App\Models\Project::query()->first();
        if (! $user || ! $project) {
            $this->markTestSkipped('Demo project is not seeded.');
        }

        $page = $this->actingAs($user)->get(route('projects.show', $project));
        $page->assertOk();
        $page->assertSee('data-kpi="status"', false);
        $page->assertSee('data-kpi="importance"', false);
        $page->assertSee($project->status);
        $page->assertSee($project->business_importance);
    }

    public function test_portfolio_complete_first_copy_is_forced_light_and_tasks_use_bootstrap_pagination(): void
    {
        $user = \App\Models\User::where('email', 'admin@pmoai.com')->first();
        $portfolio = \App\Models\Portfolio::where('name', 'Digital Transformation')->first();
        if (! $user || ! $portfolio) {
            $this->markTestSkipped('Demo portfolio is not seeded.');
        }

        $css = file_get_contents(public_path('css/pmo.css'));
        $this->assertStringContainsString('.pmo-complete-first .text-muted', $css);
        $this->assertStringContainsString('color: rgba(255, 255, 255, .82) !important', $css);
        $this->assertStringContainsString('nav[aria-label="Pagination Navigation"] svg', $css);

        $page = $this->actingAs($user)->get(route('portfolios.show', $portfolio));
        $page->assertOk();
        $page->assertSee('pmo-complete-first__copy', false);
        $page->assertSee('pmo-complete-first__meta', false);
        $page->assertDontSee('text-muted mb-3', false);

        $tasks = $this->actingAs($user)->get(route('tasks.index'));
        $tasks->assertOk();
        $tasks->assertDontSee('w-5 h-5', false);
        if (str_contains($tasks->getContent(), 'role="navigation"') || str_contains($tasks->getContent(), 'class="pagination"')) {
            $tasks->assertSee('class="pagination"', false);
        }
    }

    public function test_risk_resolve_triggers_do_not_persist_new_risks(): void
    {
        $service = app(AiDetectedRiskService::class);
        $this->assertFalse($service->shouldPersistRiskRecords('risk_resolved'));
        $this->assertFalse($service->shouldPersistRiskRecords('risk_updated'));
        $this->assertFalse($service->shouldPersistRiskRecords('task_updated'));
        $this->assertFalse($service->shouldPersistRiskRecords('task_created'));

        $execution = new \App\Models\Project(['current_stage' => 'Execution']);
        $testing = new \App\Models\ProjectStage;
        $testing->name = 'Testing & Review';
        $testing->sort_order = 2;
        $current = new \App\Models\ProjectStage;
        $current->name = 'Execution';
        $current->sort_order = 1;
        $execution->setRelation('stages', collect([$current, $testing]));
        $execution->setRelation('risks', collect());

        $outcome = $service->outcomeForAnalysis($execution, [
            'suggested_risks' => [
                ['title' => 'Defect leakage in testing', 'reason' => 'Testing & Review may find defects after execution.', 'severity' => 'High', 'needed' => true],
                ['title' => 'Integration work is blocked', 'reason' => 'A delivery task is blocked and overdue.', 'severity' => 'High', 'needed' => true],
            ],
        ], [], 'task_updated', false);
        $this->assertSame([], $outcome['create']);
        $this->assertCount(2, $outcome['suggest']);

        $this->assertFalse($service->isNeededNow($execution, [
            'title' => 'UAT sign-off risk',
            'reason' => 'Stakeholder availability for testing and review.',
            'severity' => 'High',
        ]));
        $this->assertTrue($service->isNeededNow($execution, [
            'title' => 'Integration work is blocked',
            'reason' => 'A delivery task is blocked and overdue.',
            'severity' => 'High',
        ]));

        $created = $service->outcomeForAnalysis($execution, [
            'suggested_risks' => [
                ['title' => 'Defect leakage in testing', 'reason' => 'Testing phase may find defects.', 'severity' => 'High'],
                ['title' => 'Integration work is blocked', 'reason' => 'A delivery task is blocked and overdue.', 'severity' => 'High'],
            ],
        ], [], 'project_updated', false);
        $this->assertSame(['Integration work is blocked'], array_column($created['create'], 'title'));
        $this->assertSame(['Defect leakage in testing'], array_column($created['suggest'], 'title'));
    }

    public function test_stage_progress_counts_tasks_and_risks_and_waits_for_both(): void
    {
        $service = app(\App\Services\ProjectPhaseService::class);
        $project = new \App\Models\Project(['current_stage' => 'Initiation', 'current_project_stage_id' => 1]);
        $stage = new \App\Models\ProjectStage(['name' => 'Initiation', 'status' => 'In Progress']);
        $stage->id = 1;

        $done = new \App\Models\Task(['project_stage_id' => 1, 'status' => 'Completed', 'progress' => 100]);
        $open = new \App\Models\Task(['project_stage_id' => 1, 'status' => 'Not Started', 'progress' => 0]);
        $risk = new \App\Models\ProjectRisk(['project_stage_id' => 1, 'status' => 'Open']);
        $project->setRelation('tasks', collect([$done, $open]));
        $project->setRelation('risks', collect([$risk]));

        $this->assertEquals(33.33, $service->workProgressPercent($stage, $project));
        $this->assertFalse($service->stageWorkIsComplete($stage, $project));

        $open->status = 'Completed';
        $open->progress = 100;
        $risk->status = 'Resolved';
        $this->assertEquals(100.0, $service->workProgressPercent($stage, $project));
        $this->assertTrue($service->stageWorkIsComplete($stage, $project));
    }
}