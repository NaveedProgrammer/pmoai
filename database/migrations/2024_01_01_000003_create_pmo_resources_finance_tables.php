<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('resources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('employee_name');
            $table->string('email')->nullable();
            $table->string('designation')->nullable();
            $table->string('department')->nullable();
            $table->text('skills')->nullable();
            $table->decimal('available_hours_per_week', 8, 2)->default(40);
            $table->string('availability_status', 32)->default('Available');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('resource_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('resource_id')->constrained()->cascadeOnDelete();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->decimal('allocated_hours_per_week', 8, 2)->default(0);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('expense_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('project_expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('expense_category_id')->nullable()->constrained('expense_categories')->nullOnDelete();
            $table->string('description');
            $table->decimal('amount', 15, 2);
            $table->date('expense_date');
            $table->string('reference_number')->nullable();
            $table->text('notes')->nullable();
            $table->string('receipt_path')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('project_budget_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->decimal('previous_budget', 15, 2);
            $table->decimal('new_budget', 15, 2);
            $table->text('reason')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('project_risks', function (Blueprint $table) {
            $table->id();
            $table->string('risk_code', 32)->unique();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('task_id')->nullable()->constrained('tasks')->nullOnDelete();
            $table->foreignId('project_stage_id')->nullable()->constrained('project_stages')->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('type', 32)->default('Risk');
            $table->string('severity', 32)->default('Medium');
            $table->string('probability', 32)->nullable();
            $table->string('impact', 32)->nullable();
            $table->foreignId('responsible_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('identified_date')->nullable();
            $table->date('target_resolution_date')->nullable();
            $table->text('mitigation_action')->nullable();
            $table->string('status', 32)->default('Open');
            $table->boolean('ai_suggested')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('project_dependencies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('dependent_project_id')->constrained('projects')->cascadeOnDelete();
            $table->text('description')->nullable();
            $table->string('dependency_type', 32)->default('finish_to_start');
            $table->date('required_completion_date')->nullable();
            $table->string('status', 32)->default('Active');
            $table->timestamps();
            $table->unique(['source_project_id', 'dependent_project_id'], 'proj_deps_pair_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_dependencies');
        Schema::dropIfExists('project_risks');
        Schema::dropIfExists('project_budget_history');
        Schema::dropIfExists('project_expenses');
        Schema::dropIfExists('expense_categories');
        Schema::dropIfExists('resource_allocations');
        Schema::dropIfExists('resources');
    }
};