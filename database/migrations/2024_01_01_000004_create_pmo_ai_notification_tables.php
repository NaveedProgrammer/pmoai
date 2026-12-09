<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_analysis_runs', function (Blueprint $table) {
            $table->id();
            $table->string('scope_type', 32)->default('portfolio');
            $table->unsignedBigInteger('scope_id')->nullable();
            $table->string('status', 32)->default('pending');
            $table->string('trigger', 64)->nullable();
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->text('error_message')->nullable();
            $table->unsignedInteger('projects_analyzed')->default(0);
            $table->foreignId('initiated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'scope_type']);
        });

        Schema::create('ai_project_analyses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_analysis_run_id')->constrained('ai_analysis_runs')->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('priority_rank')->nullable();
            $table->unsignedInteger('previous_priority_rank')->nullable();
            $table->decimal('priority_score', 8, 2)->nullable();
            $table->json('priority_score_breakdown')->nullable();
            $table->string('project_health', 32)->nullable();
            $table->string('risk_level', 32)->nullable();
            $table->string('confidence', 32)->nullable();
            $table->text('analysis')->nullable();
            $table->text('priority_reason')->nullable();
            $table->text('stage_analysis')->nullable();
            $table->text('costing_analysis')->nullable();
            $table->text('resource_analysis')->nullable();
            $table->text('dependency_analysis')->nullable();
            $table->json('recommended_actions')->nullable();
            $table->json('missing_information')->nullable();
            $table->boolean('requires_attention')->default(false);
            $table->timestamps();
            $table->index(['project_id', 'created_at']);
        });

        Schema::create('ai_portfolio_analyses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ai_analysis_run_id')->constrained('ai_analysis_runs')->cascadeOnDelete();
            $table->foreignId('portfolio_id')->nullable()->constrained('portfolios')->nullOnDelete();
            $table->text('executive_summary')->nullable();
            $table->string('portfolio_health', 32)->nullable();
            $table->unsignedBigInteger('top_priority_project_id')->nullable();
            $table->json('major_risks')->nullable();
            $table->json('recommended_actions')->nullable();
            $table->json('full_response')->nullable();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 64);
            $table->string('severity', 32)->default('Medium');
            $table->string('title');
            $table->text('message');
            $table->string('current_stage', 128)->nullable();
            $table->text('recommended_action')->nullable();
            $table->string('dedupe_key')->nullable();
            $table->boolean('is_read')->default(false);
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'is_read']);
            $table->index('dedupe_key');
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->nullableMorphs('subject');
            $table->string('action', 64);
            $table->text('description')->nullable();
            $table->json('properties')->nullable();
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('ai_portfolio_analyses');
        Schema::dropIfExists('ai_project_analyses');
        Schema::dropIfExists('ai_analysis_runs');
    }
};