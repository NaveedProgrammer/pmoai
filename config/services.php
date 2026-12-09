<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
        'scheme' => 'https',
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'ai' => [
        'provider' => env('AI_PROVIDER', 'groq'),
    ],

    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'api_url' => env('OPENAI_API_URL', 'https://api.openai.com/v1'),
        'timeout' => env('OPENAI_TIMEOUT', 90),
        'max_tokens' => env('OPENAI_MAX_TOKENS', 4096),
        'portfolio_max_tokens' => env('OPENAI_PORTFOLIO_MAX_TOKENS', 4096),
        'project_max_tokens' => env('OPENAI_PROJECT_MAX_TOKENS', 4096),
        'chat_max_tokens' => env('OPENAI_CHAT_MAX_TOKENS', 2048),
    ],

    'groq' => [
        'api_key' => env('GROQ_API_KEY'),
        'api_url' => env('GROQ_API_URL', 'https://api.groq.com/openai/v1'),
        'model' => env('GROQ_MODEL', 'allam-2-7b'),
        'fallback_model' => env('GROQ_FALLBACK_MODEL', 'qwen/qwen3.8-27b'),
        'timeout' => env('GROQ_TIMEOUT', 60),
        'auto_analysis' => env('AI_AUTO_ANALYSIS', true),
        'analysis_interval' => env('AI_ANALYSIS_INTERVAL', 60),
        'analysis_debounce' => env('AI_ANALYSIS_DEBOUNCE', 120),
        'auto_create_risks' => env('AI_AUTO_CREATE_RISKS', true),
        'risk_budget_threshold' => env('AI_RISK_BUDGET_THRESHOLD', 85),
        // Groq on_demand tier OTPM is often 1000 — keep defaults under that (see GROQ_OUTPUT_TOKEN_CEILING)
        'max_tokens' => env('GROQ_MAX_TOKENS', 896),
        'portfolio_max_tokens' => env('GROQ_PORTFOLIO_MAX_TOKENS', 768),
        'project_max_tokens' => env('GROQ_PROJECT_MAX_TOKENS', 768),
        'chat_max_tokens' => env('GROQ_CHAT_MAX_TOKENS', 512),
        'output_token_ceiling' => env('GROQ_OUTPUT_TOKEN_CEILING', 896),
        // App-side spacing between Groq calls (only when GROQ_ENFORCE_SPACING=true)
        'enforce_spacing' => env('GROQ_ENFORCE_SPACING', false),
        // Cache Groq 429 and block further calls until Retry-After (only when true)
        'cache_provider_rate_limit' => env('GROQ_CACHE_PROVIDER_RATE_LIMIT', false),
        'min_seconds_between_calls' => env('GROQ_MIN_SECONDS_BETWEEN_CALLS', 0),
        'min_seconds_between_chat' => env('GROQ_MIN_SECONDS_BETWEEN_CHAT', 0),
    ],

];
