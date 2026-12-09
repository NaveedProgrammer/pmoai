<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_project_analyses', function (Blueprint $table) {
            $table->json('temporal_insights')->nullable()->after('analysis');
            $table->string('change_trigger', 64)->nullable()->after('temporal_insights');
            $table->json('changes_detected')->nullable()->after('change_trigger');
        });
    }

    public function down(): void
    {
        Schema::table('ai_project_analyses', function (Blueprint $table) {
            $table->dropColumn(['temporal_insights', 'change_trigger', 'changes_detected']);
        });
    }
};