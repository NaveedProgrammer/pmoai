<?php

namespace App\Services;

use Illuminate\Support\Facades\Crypt;

class AiProviderService
{
    public const GROQ = 'groq';

    public const OPENAI = 'openai';

    public const OPENAI_MODEL = 'gpt-4o';

    public function __construct(private SettingsService $settings) {}

    public function provider(): string
    {
        $stored = strtolower(trim((string) $this->settings->get('ai_provider', '')));
        if (in_array($stored, [self::GROQ, self::OPENAI], true)) {
            return $stored;
        }

        $env = strtolower(trim((string) config('services.ai.provider', self::GROQ)));

        return $env === self::OPENAI ? self::OPENAI : self::GROQ;
    }

    public function isOpenAi(): bool
    {
        return $this->provider() === self::OPENAI;
    }

    public function usesGroqLimits(): bool
    {
        return ! $this->isOpenAi();
    }

    public function label(): string
    {
        return $this->isOpenAi() ? 'OpenAI' : 'Groq';
    }

    public function keyEnvName(): string
    {
        return $this->isOpenAi() ? 'OPENAI_API_KEY' : 'GROQ_API_KEY';
    }

    public function model(): string
    {
        if ($this->isOpenAi()) {
            return self::OPENAI_MODEL;
        }

        $fromSettings = trim((string) $this->settings->get('groq_model', ''));
        if ($fromSettings !== '') {
            return $fromSettings;
        }

        return (string) config('services.groq.model', 'allam-2-7b');
    }

    /**
     * @return list<string>
     */
    public function models(): array
    {
        if ($this->isOpenAi()) {
            return [self::OPENAI_MODEL];
        }

        $primary = $this->model();
        $fallback = (string) config('services.groq.fallback_model');

        return array_values(array_unique(array_filter([
            $primary,
            $fallback !== '' && $fallback !== $primary ? $fallback : null,
        ])));
    }

    public function openAiKey(): string
    {
        $stored = trim((string) $this->settings->get('openai_api_key', ''));
        if ($stored !== '') {
            try {
                $decrypted = trim(Crypt::decryptString($stored));
                if ($decrypted !== '') {
                    return $decrypted;
                }
            } catch (\Throwable) {
                return $stored;
            }
        }

        return trim((string) config('services.openai.api_key'));
    }

    public function apiKey(): string
    {
        $key = $this->isOpenAi()
            ? $this->openAiKey()
            : (string) config('services.groq.api_key');

        return trim($key);
    }

    public function hasApiKey(): bool
    {
        return $this->apiKey() !== '';
    }

    public function apiUrl(): string
    {
        $url = $this->isOpenAi()
            ? (string) config('services.openai.api_url', 'https://api.openai.com/v1')
            : (string) config('services.groq.api_url', 'https://api.groq.com/openai/v1');

        return rtrim($url, '/');
    }

    public function timeout(): int
    {
        return max(15, (int) ($this->isOpenAi()
            ? config('services.openai.timeout', 90)
            : config('services.groq.timeout', 60)));
    }

    public function maxTokens(string $kind): int
    {
        if ($this->isOpenAi()) {
            return match ($kind) {
                'chat' => (int) config('services.openai.chat_max_tokens', 2048),
                'portfolio' => (int) config('services.openai.portfolio_max_tokens', 4096),
                'project' => (int) config('services.openai.project_max_tokens', 4096),
                default => (int) config('services.openai.max_tokens', 4096),
            };
        }

        return match ($kind) {
            'chat' => (int) config('services.groq.chat_max_tokens', 512),
            'portfolio' => (int) config('services.groq.portfolio_max_tokens', 768),
            'project' => (int) config('services.groq.project_max_tokens', 768),
            default => (int) config('services.groq.max_tokens', 896),
        };
    }

    public function missingKeyMessage(): string
    {
        return $this->label().' API key is not configured. Add '.$this->keyEnvName().' to your .env file.';
    }

    public function chatUnavailableMessage(): string
    {
        return $this->label().' is not configured. Add '.$this->keyEnvName().' to .env to use PMO AI chat.';
    }

    public function invalidKeyMessage(): string
    {
        return 'Invalid '.$this->label().' API key on this server. Update '.$this->keyEnvName().' in .env, then run php artisan config:clear.';
    }
}
