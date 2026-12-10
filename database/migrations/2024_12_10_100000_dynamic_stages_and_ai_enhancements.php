<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stage_templates', function (Blueprint $table) {
            $table->unsignedTinyInteger('progress_percent')->default(0)->after('description');
            $table->string('mapped_project_status', 32)->default('In Progress')->after('progress_percent');
            $table->json('completion_criteria')->nullable()->after('mapped_project_status');
            $table->json('watch_risks')->nullable()->after('completion_criteria');
            $table->boolean('is_terminal')->default(false)->after('watch_risks');
        });

        Schema::table('project_stages', function (Blueprint $table) {
            $table->unsignedTinyInteger('milestone_progress')->default(0)->after('description');
            $table->string('mapped_project_status', 32)->nullable()->after('milestone_progress');
            $table->json('completion_criteria')->nullable()->after('mapped_project_status');
            $table->boolean('is_terminal')->default(false)->after('completion_criteria');
        });

        Schema::table('projects', function (Blueprint $table) {
            $table->text('features')->nullable()->after('description');
            $table->foreignId('current_project_stage_id')->nullable()->after('current_stage')
                ->constrained('project_stages')->nullOnDelete();
        });

        Schema::table('ai_project_analyses', function (Blueprint $table) {
            $table->string('budget_recommendation', 64)->nullable()->after('costing_analysis');
            $table->text('budget_recommendation_reason')->nullable()->after('budget_recommendation');
            $table->decimal('budget_approved', 14, 2)->nullable()->after('budget_recommendation_reason');
            $table->decimal('budget_actual', 14, 2)->nullable()->after('budget_approved');
            $table->decimal('budget_remaining', 14, 2)->nullable()->after('budget_actual');
            $table->decimal('budget_overrun', 14, 2)->nullable()->after('budget_remaining');
        });

        $defaults = [
            'Initiation' => ['progress_percent' => 0, 'mapped_project_status' => 'In Progress', 'is_terminal' => false],
            'Initiate' => ['progress_percent' => 0, 'mapped_project_status' => 'In Progress', 'is_terminal' => false],
            'Planning' => ['progress_percent' => 20, 'mapped_project_status' => 'In Progress', 'is_terminal' => false],
            'Plan Complete' => ['progress_percent' => 30, 'mapped_project_status' => 'In Progress', 'is_terminal' => false],
            'Execution' => ['progress_percent' => 65, 'mapped_project_status' => 'In Progress', 'is_terminal' => false],
            'Execute' => ['progress_percent' => 65, 'mapped_project_status' => 'In Progress', 'is_terminal' => false],
            'Testing & Review' => ['progress_percent' => 85, 'mapped_project_status' => 'In Progress', 'is_terminal' => false],
            'Testing' => ['progress_percent' => 85, 'mapped_project_status' => 'In Progress', 'is_terminal' => false],
            'Closure' => ['progress_percent' => 100, 'mapped_project_status' => 'Completed', 'is_terminal' => true],
            'Closing' => ['progress_percent' => 100, 'mapped_project_status' => 'Completed', 'is_terminal' => true],
            'Close' => ['progress_percent' => 100, 'mapped_project_status' => 'Completed', 'is_terminal' => true],
        ];

        foreach ($defaults as $name => $meta) {
            DB::table('stage_templates')->where('name', $name)->update($meta);
        }

        $templates = collect(DB::table('stage_templates')->orderBy('sort_order')->get());
        if ($templates->isNotEmpty() && ! $templates->contains(fn ($t) => (int) $t->progress_percent === 100)) {
            $last = $templates->last();
            DB::table('stage_templates')->where('id', $last->id)->update([
                'progress_percent' => 100,
                'mapped_project_status' => 'Completed',
                'is_terminal' => true,
            ]);
        }

        $projectStages = DB::table('project_stages')
            ->leftJoin('stage_templates', 'project_stages.stage_template_id', '=', 'stage_templates.id')
            ->select('project_stages.id', 'stage_templates.progress_percent', 'stage_templates.mapped_project_status',
                'stage_templates.completion_criteria', 'stage_templates.is_terminal', 'stage_templates.watch_risks')
            ->get();

        foreach ($projectStages as $row) {
            if ($row->progress_percent === null) {
                continue;
            }
            DB::table('project_stages')->where('id', $row->id)->update([
                'milestone_progress' => (int) $row->progress_percent,
                'mapped_project_status' => $row->mapped_project_status ?? 'In Progress',
                'completion_criteria' => $row->completion_criteria,
                'is_terminal' => (bool) $row->is_terminal,
            ]);
        }

        $projects = DB::table('projects')->select('id', 'current_stage')->get();
        foreach ($projects as $p) {
            $stageId = DB::table('project_stages')
                ->where('project_id', $p->id)
                ->where('name', $p->current_stage)
                ->value('id');
            if (! $stageId) {
                $stageId = DB::table('project_stages')
                    ->where('project_id', $p->id)
                    ->orderBy('sort_order')
                    ->value('id');
            }
            if ($stageId) {
                DB::table('projects')->where('id', $p->id)->update(['current_project_stage_id' => $stageId]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropConstrainedForeignId('current_project_stage_id');
            $table->dropColumn('features');
        });

        Schema::table('ai_project_analyses', function (Blueprint $table) {
            $table->dropColumn([
                'budget_recommendation', 'budget_recommendation_reason', 'budget_approved',
                'budget_actual', 'budget_remaining', 'budget_overrun',
            ]);
        });

        Schema::table('project_stages', function (Blueprint $table) {
            $table->dropColumn(['milestone_progress', 'mapped_project_status', 'completion_criteria', 'is_terminal']);
        });

        Schema::table('stage_templates', function (Blueprint $table) {
            $table->dropColumn([
                'progress_percent', 'mapped_project_status', 'completion_criteria', 'watch_risks', 'is_terminal',
            ]);
        });
    }
};