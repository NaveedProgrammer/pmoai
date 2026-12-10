<?php

namespace Tests\Feature;

use App\Models\StageTemplate;
use App\Services\StageTemplateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DynamicStageTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_final_stage_must_be_one_hundred_percent(): void
    {
        $this->seed();

        StageTemplate::query()->update(['is_active' => false]);
        StageTemplate::create([
            'name' => 'A',
            'sort_order' => 1,
            'progress_percent' => 50,
            'mapped_project_status' => 'In Progress',
            'is_active' => true,
        ]);

        $this->expectException(ValidationException::class);
        app(StageTemplateService::class)->validateTemplateSet();
    }
}