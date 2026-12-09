<?php

namespace App\Providers;

use App\Models\PmoNotification;
use App\Services\AiProviderService;
use App\Services\SettingsService;
use App\Support\PmoConstants;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        $settings = app(SettingsService::class);
        $ai = app(AiProviderService::class);
        View::share([
            'pmoAppName' => $settings->appName(),
            'pmoCompanyName' => $settings->companyName(),
            'pmoCurrency' => $settings->currency(),
            'pmoRoles' => PmoConstants::class,
            'pmoAiProvider' => $ai->provider(),
            'pmoAiProviderLabel' => $ai->label(),
            'pmoAiModel' => $ai->model(),
            'pmoAiKeyName' => $ai->keyEnvName(),
        ]);

        View::composer('layouts.app', function ($view) {
            $unreadNotifications = 0;
            $recentNotifications = collect();
            if (auth()->check()) {
                $uid = auth()->id();
                $unreadNotifications = PmoNotification::where('user_id', $uid)->where('is_read', false)->count();
                $recentNotifications = PmoNotification::with('project')
                    ->where('user_id', $uid)
                    ->latest()
                    ->limit(6)
                    ->get();
            }
            $view->with(compact('unreadNotifications', 'recentNotifications'));

            $existing = $view->getData();
            if (! isset($existing['pmoAssistantChatUrl'])) {
                $view->with([
                    'pmoAssistantChatUrl' => route('ai.chat'),
                    'pmoAssistantChatScope' => 'global',
                    'pmoAssistantChatTitle' => 'Ask PMO AI',
                    'pmoAssistantChatSubtitle' => 'Portfolio & all projects',
                    'pmoAssistantChatIntro' => 'Hi — I can help with portfolio priorities, budgets, risks, deadlines, and comparisons across the projects you can access. Ask about any project or what to focus on first.',
                ]);
            }
        });
    }
}
