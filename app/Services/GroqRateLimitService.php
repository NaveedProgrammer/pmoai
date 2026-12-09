<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class GroqRateLimitService
{
    public const TIER_HEAVY = 'heavy';

    public const TIER_LIGHT = 'light';

    protected const GLOBAL_KEY = 'groq_rate_limit:global';

    protected const LAST_CALL_KEY = 'groq_rate_limit:last_call';

    protected const LAST_LIGHT_KEY = 'groq_rate_limit:last_call_light';

    public function cachesProviderRateLimit(): bool
    {
        return (bool) config('services.groq.cache_provider_rate_limit', false);
    }

    public function enforcesSpacing(): bool
    {
        return (bool) config('services.groq.enforce_spacing', false);
    }

    public function isBlocked(?string $model = null): bool
    {
        if (! $this->cachesProviderRateLimit()) {
            return false;
        }

        return $this->secondsUntilReady($model) > 0;
    }

    public function secondsUntilReady(?string $model = null): int
    {
        if (! $this->cachesProviderRateLimit()) {
            return 0;
        }

        $until = max(
            (int) Cache::get(self::GLOBAL_KEY, 0),
            $model ? (int) Cache::get($this->modelKey($model), 0) : 0,
        );

        return max(0, $until - time());
    }

    public function blockedErrorMessage(?string $model = null): string
    {
        $seconds = $this->secondsUntilReady($model);
        if ($seconds <= 0) {
            return '';
        }

        return $this->formatWaitMessage($seconds);
    }

    /**
     * @param  self::TIER_*  $tier  heavy = portfolio/project analysis; light = chat & test
     */
    public function assertCanCall(?string $model = null, string $tier = self::TIER_HEAVY): ?string
    {
        $blocked = $this->blockedErrorMessage($model);
        if ($blocked !== '') {
            return $blocked;
        }

        $minGap = $this->minGapForTier($tier);
        if ($minGap <= 0) {
            return null;
        }

        $lastKey = $tier === self::TIER_LIGHT ? self::LAST_LIGHT_KEY : self::LAST_CALL_KEY;
        $lastCall = (int) Cache::get($lastKey, 0);
        $elapsed = time() - $lastCall;
        if ($lastCall > 0 && $elapsed < $minGap) {
            $wait = $minGap - $elapsed;
            $duration = $this->formatHumanDuration($wait);

            if ($tier === self::TIER_LIGHT) {
                return 'Assistant cooldown — try again in about '.$duration.'.';
            }

            return 'Analysis cooldown — run AI again in about '.$duration.'.';
        }

        return null;
    }

    public function recordSuccessfulCall(string $tier = self::TIER_HEAVY): void
    {
        $key = $tier === self::TIER_LIGHT ? self::LAST_LIGHT_KEY : self::LAST_CALL_KEY;
        Cache::put($key, time(), now()->addHours(2));
    }

    /** Remove app-side Groq cooldown keys (after changing .env or a stuck “rate limit” toast). */
    public function clearCachedLimits(): void
    {
        Cache::forget(self::GLOBAL_KEY);
        Cache::forget(self::LAST_CALL_KEY);
        Cache::forget(self::LAST_LIGHT_KEY);

        foreach (array_filter([
            config('services.groq.model'),
            config('services.groq.fallback_model'),
        ]) as $model) {
            Cache::forget($this->modelKey((string) $model));
        }
    }

    protected function minGapForTier(string $tier): int
    {
        if (! $this->enforcesSpacing()) {
            return 0;
        }

        if ($tier === self::TIER_LIGHT) {
            return max(0, (int) config('services.groq.min_seconds_between_chat', 0));
        }

        return max(0, (int) config('services.groq.min_seconds_between_calls', 0));
    }

    public function recordRateLimit(string $model, int $retryAfterSeconds): void
    {
        if (! $this->cachesProviderRateLimit()) {
            return;
        }

        $retryAfterSeconds = max(30, min($retryAfterSeconds, 7200));
        $until = time() + $retryAfterSeconds;

        Cache::put($this->modelKey($model), $until, now()->addSeconds($retryAfterSeconds + 60));
        Cache::put(self::GLOBAL_KEY, $until, now()->addSeconds(min($retryAfterSeconds, 300) + 60));
    }

    public function isModelBlocked(string $model): bool
    {
        if (! $this->cachesProviderRateLimit()) {
            return false;
        }

        return (int) Cache::get($this->modelKey($model), 0) > time();
    }

    protected function modelKey(string $model): string
    {
        return 'groq_rate_limit:model:'.md5($model);
    }

    protected function formatWaitMessage(int $seconds): string
    {
        $duration = $this->formatHumanDuration($seconds);

        if ($seconds >= 3600) {
            return 'AI rate limit reached. Retry in about '.$duration.'. Requests are paused until it clears.';
        }

        return 'AI rate limit reached. Try again in about '.$duration.'. Avoid repeated Run AI clicks.';
    }

    protected function formatHumanDuration(int $seconds): string
    {
        $seconds = max(1, $seconds);

        if ($seconds < 60) {
            return $seconds === 1 ? '1 second' : $seconds.' seconds';
        }

        $minutes = (int) ceil($seconds / 60);

        return $minutes === 1 ? '1 minute' : $minutes.' minutes';
    }
}