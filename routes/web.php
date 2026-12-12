<?php

use App\Http\Controllers\AIAnalysisController;
use App\Http\Controllers\AiInsightsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DependencyController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PortfolioController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectStageController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ResourceController;
use App\Http\Controllers\RiskController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\UserController;
use App\Support\PmoPermissions;
use App\Support\PmoConstants;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('landing');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/help', [HelpController::class, 'index'])->name('help.index');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/change-password', [AuthController::class, 'showChangePassword'])->name('password.change');
    Route::put('/change-password', [AuthController::class, 'changePassword'])->name('password.update');

    Route::resource('portfolios', PortfolioController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
    Route::post('ai/analyze', [AIAnalysisController::class, 'run'])->name('ai.run');
    Route::post('ai/chat', [AIAnalysisController::class, 'assistantChat'])
        ->middleware('throttle:30,1')
        ->name('ai.chat');
    Route::post('ai/test-connection', [AIAnalysisController::class, 'testConnection'])->name('ai.test');

    Route::middleware('project.access')->group(function () {
        Route::get('projects/{project}/analyze', fn () => abort(405));
        Route::post('projects/{project}/analyze', [AIAnalysisController::class, 'runProject'])->name('projects.analyze');
        Route::post('projects/{project}/ai-chat', [AIAnalysisController::class, 'projectChat'])
            ->middleware('throttle:30,1')
            ->name('projects.ai-chat');
    });

    Route::post('portfolios/{portfolio}/analyze', [AIAnalysisController::class, 'runPortfolio'])->name('portfolios.analyze');

    Route::get('projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::post('projects', [ProjectController::class, 'store'])->name('projects.store');
    Route::middleware('project.access')->group(function () {
        Route::get('projects/{project}/completion-report', [ReportController::class, 'projectCompletion'])->name('projects.completion-report');
        Route::get('projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
        Route::put('projects/{project}', [ProjectController::class, 'update'])->name('projects.update');
        Route::post('projects/{project}/stages/{stage}/approve', [ProjectStageController::class, 'approve'])->name('stages.approve');
        Route::delete('projects/{project}', [ProjectController::class, 'destroy'])->name('projects.destroy');
    });

    Route::get('stages', [ProjectStageController::class, 'index'])->name('stages.index');
    Route::put('stages/{stage}', [ProjectStageController::class, 'update'])->name('stages.update');

    Route::get('tasks', [TaskController::class, 'index'])->name('tasks.index');
    Route::get('my-tasks', [TaskController::class, 'myTasks'])->name('tasks.my');
    Route::post('tasks', [TaskController::class, 'store'])->name('tasks.store');
    Route::put('tasks/{task}', [TaskController::class, 'update'])->name('tasks.update');
    Route::patch('tasks/{task}/status', [TaskController::class, 'updateStatus'])->name('tasks.status');
    Route::post('tasks/{task}/approve', [TaskController::class, 'approve'])->name('tasks.approve');
    Route::post('tasks/{task}/reject', [TaskController::class, 'reject'])->name('tasks.reject');

    Route::get('resources', [ResourceController::class, 'index'])->name('resources.index');
    Route::post('resources', [ResourceController::class, 'store'])->name('resources.store');
    Route::post('resource-allocations', [ResourceController::class, 'allocate'])->name('resources.allocate');

    Route::get('expenses', [ExpenseController::class, 'index'])->name('expenses.index');
    Route::post('expenses', [ExpenseController::class, 'store'])->name('expenses.store');

    Route::get('risks', [RiskController::class, 'index'])->name('risks.index');
    Route::post('risks', [RiskController::class, 'store'])->name('risks.store');
    Route::put('risks/{risk}', [RiskController::class, 'update'])->name('risks.update');
    Route::patch('risks/{risk}/status', [RiskController::class, 'updateStatus'])->name('risks.status');
    Route::post('risks/{risk}/approve', [RiskController::class, 'approve'])->name('risks.approve');
    Route::post('risks/{risk}/reject', [RiskController::class, 'reject'])->name('risks.reject');

    Route::get('dependencies', [DependencyController::class, 'index'])->name('dependencies.index');
    Route::post('dependencies', [DependencyController::class, 'store'])->name('dependencies.store');

    Route::get('ai-insights', [AiInsightsController::class, 'index'])->name('ai.insights');

    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/{notification}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('reports/{type}', [ReportController::class, 'show'])->name('reports.show');

    Route::middleware('permission:'.PmoPermissions::MANAGE_USERS)->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::post('users', [UserController::class, 'store'])->name('users.store');
        Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
    });

    Route::get('settings', [SettingController::class, 'index'])->name('settings.index');

    Route::middleware('permission:'.PmoPermissions::MANAGE_SETTINGS)->group(function () {
        Route::put('settings/general', [SettingController::class, 'updateGeneral'])->name('settings.general');
        Route::put('settings/priority', [SettingController::class, 'updatePriorityWeights'])->name('settings.priority');
        Route::put('settings/ai', [SettingController::class, 'updateAi'])->name('settings.ai');
        Route::post('settings/groq-clear-rate-limit', [SettingController::class, 'clearGroqRateLimit'])->name('settings.groq-clear-rate-limit');
        Route::post('settings/stages', [SettingController::class, 'storeStage'])->name('settings.stages.store');
        Route::put('settings/stages/{stage}', [SettingController::class, 'updateStage'])->name('settings.stages.update');
        Route::delete('settings/stages/{stage}', [SettingController::class, 'destroyStage'])->name('settings.stages.destroy');
        Route::post('settings/stages/reorder', [SettingController::class, 'reorderStages'])->name('settings.stages.reorder');
    });

    Route::middleware('permission:'.PmoPermissions::MANAGE_ROLES)->group(function () {
        Route::post('roles', [RoleController::class, 'store'])->name('roles.store');
        Route::put('roles/{role}', [RoleController::class, 'update'])->name('roles.update');
        Route::delete('roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
    });
});