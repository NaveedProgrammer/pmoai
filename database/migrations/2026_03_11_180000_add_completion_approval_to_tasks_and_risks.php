<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->string('approval_status', 32)->nullable()->after('status');
            $table->string('approval_previous_status', 32)->nullable()->after('approval_status');
            $table->foreignId('completion_requested_by')->nullable()->after('approval_previous_status')->constrained('users')->nullOnDelete();
            $table->timestamp('completion_requested_at')->nullable()->after('completion_requested_by');
            $table->foreignId('approved_by')->nullable()->after('completion_requested_at')->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by');
            $table->text('approval_note')->nullable()->after('approved_at');
        });

        Schema::table('project_risks', function (Blueprint $table) {
            $table->string('approval_status', 32)->nullable()->after('status');
            $table->string('approval_previous_status', 32)->nullable()->after('approval_status');
            $table->foreignId('completion_requested_by')->nullable()->after('approval_previous_status')->constrained('users')->nullOnDelete();
            $table->timestamp('completion_requested_at')->nullable()->after('completion_requested_by');
            $table->foreignId('approved_by')->nullable()->after('completion_requested_at')->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable()->after('approved_by');
            $table->text('approval_note')->nullable()->after('approved_at');
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('completion_requested_by');
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn([
                'approval_status', 'approval_previous_status',
                'completion_requested_at', 'approved_at', 'approval_note',
            ]);
        });

        Schema::table('project_risks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('completion_requested_by');
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn([
                'approval_status', 'approval_previous_status',
                'completion_requested_at', 'approved_at', 'approval_note',
            ]);
        });
    }
};
