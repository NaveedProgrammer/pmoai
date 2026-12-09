<?php

namespace App\Console\Commands;

use App\Http\Controllers\AIAnalysisController;
use App\Models\Project;
use App\Services\AiProviderService;
use App\Services\SettingsService;
use Illuminate\Console\Command;

class PmoAnalyzeCommand extends Command
{
    protected $signature = 'pmo:analyze {--force : Run even if auto analysis is disabled}';

    protected $description = 'Run PMO portfolio AI analysis for pending or scheduled updates';

    public function handle(AIAnalysisController $ai, SettingsService $settings, AiProviderService $provider): int
    {
        if (! $provider->hasApiKey()) {
            $this->warn($provider->missingKeyMessage());

            return self::FAILURE;
        }

        $auto = filter_var(config('services.groq.auto_analysis', true), FILTER_VALIDATE_BOOL);
        if (! $auto && ! $this->option('force')) {
            $this->info('Automatic analysis is disabled.');

            return self::SUCCESS;
        }

        $pending = Project::where('ai_analysis_pending', true)
            ->whereNotIn('status', ['Completed', 'Cancelled'])
            ->exists();

        if (! $pending && ! $this->option('force')) {
            $this->info('No pending analysis.');

            return self::SUCCESS;
        }

        $result = $ai->executePortfolioAnalysis('scheduler', null);
        if ($result['success']) {
            $this->info('Analysis completed. Run #'.$result['run_id']);

            return self::SUCCESS;
        }

        $this->error($result['message'] ?? 'Failed');

        return self::FAILURE;
    }
}