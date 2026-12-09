<?php

namespace App\Console\Commands;

use App\Services\GroqRateLimitService;
use Illuminate\Console\Command;

class GroqClearRateLimitCommand extends Command
{
    protected $signature = 'groq:clear-rate-limit';

    protected $description = 'Clear app-side Groq cooldown cache (spacing / cached 429 timers)';

    public function handle(GroqRateLimitService $groqRateLimit): int
    {
        $groqRateLimit->clearCachedLimits();

        $this->info('Groq app-side rate-limit cache cleared.');
        $this->line('enforce_spacing: '.($groqRateLimit->enforcesSpacing() ? 'on' : 'off'));
        $this->line('cache_provider_rate_limit: '.($groqRateLimit->cachesProviderRateLimit() ? 'on' : 'off'));

        return self::SUCCESS;
    }
}