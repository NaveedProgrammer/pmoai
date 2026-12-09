<?php

namespace App\Http\Controllers;

use App\Models\AiAnalysisRun;
use App\Models\Permission;
use App\Models\Role;
use App\Models\StageTemplate;
use App\Models\User;
use App\Services\AiProviderService;
use App\Services\GroqRateLimitService;
use App\Services\SettingsService;
use App\Support\PmoPermissions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;

class SettingController extends Controller
{
    public function index(SettingsService $settings, AiProviderService $ai)
    {
        $user = auth()->user();
        if (! $user->canManageSettings() && ! $user->canManageUsers() && ! $user->hasPermission(PmoPermissions::MANAGE_ROLES)) {
            abort(403, 'You do not have permission to access settings.');
        }

        $weights = $settings->priorityWeights();
        $stages = StageTemplate::orderBy('sort_order')->get();
        $aiRuns = AiAnalysisRun::latest()->limit(15)->get();
        $groqKey = trim((string) config('services.groq.api_key'));
        $openAiKey = $ai->openAiKey();
        $maskedKey = $groqKey !== '' ? '••••••••'.substr($groqKey, -4) : 'Not set';
        $maskedGroqKey = $maskedKey;
        $maskedOpenAiKey = $openAiKey !== '' ? '••••••••'.substr($openAiKey, -4) : 'Not set';
        $savedSettings = $settings->all();
        unset($savedSettings['openai_api_key']);

        $users = User::with('assignedRole')->latest()->paginate(15, ['*'], 'users_page');
        $roles = Role::with('permissions')->withCount('users')->orderBy('name')->get();
        $permissions = Permission::orderBy('group')->orderBy('name')->get()->groupBy('group');
        $activeTab = request('tab', 'general');

        $groqRateLimit = app(GroqRateLimitService::class);

        return view('settings.index', [
            'settings' => $savedSettings,
            'weights' => $weights,
            'stages' => $stages,
            'aiRuns' => $aiRuns,
            'maskedKey' => $maskedKey,
            'maskedGroqKey' => $maskedGroqKey,
            'maskedOpenAiKey' => $maskedOpenAiKey,
            'aiProvider' => $ai->provider(),
            'aiModel' => $ai->model(),
            'users' => $users,
            'roles' => $roles,
            'permissions' => $permissions,
            'activeTab' => $activeTab,
            'groqEnforceSpacing' => $groqRateLimit->enforcesSpacing(),
            'groqCacheProviderLimit' => $groqRateLimit->cachesProviderRateLimit(),
        ]);
    }

    public function clearGroqRateLimit(GroqRateLimitService $groqRateLimit)
    {
        $groqRateLimit->clearCachedLimits();

        return back()->with('success', 'App-side Groq cooldown cleared. Spacing: '
            .($groqRateLimit->enforcesSpacing() ? 'on' : 'off')
            .', cached 429 block: '.($groqRateLimit->cachesProviderRateLimit() ? 'on' : 'off').'.');
    }

    public function updateGeneral(Request $request, SettingsService $settings)
    {
        $data = $request->validate([
            'app_name' => 'required|string|max:255',
            'company_name' => 'required|string|max:255',
            'company_email' => 'nullable|email',
            'timezone' => 'required|string|max:64',
            'currency' => 'required|string|max:8',
            'deadline_warning_days' => 'required|integer|min:1',
            'budget_warning_threshold' => 'required|numeric|min:1|max:200',
            'project_inactivity_days' => 'required|integer|min:1',
        ]);

        foreach ($data as $key => $value) {
            $settings->set($key, $value);
        }

        return back()->with('success', 'General settings saved.');
    }

    public function updatePriorityWeights(Request $request, SettingsService $settings)
    {
        $weights = $request->input('weights', []);
        $sum = array_sum(array_map('floatval', $weights));
        if (abs($sum - 100) > 0.01) {
            return back()->with('error', 'Priority weights must total 100%.');
        }
        $settings->set('priority_weights', json_encode($weights), 'json', 'scoring');

        return back()->with('success', 'Priority weights updated.');
    }

    public function updateAi(Request $request, SettingsService $settings)
    {
        $data = $request->validate([
            'ai_auto_analysis' => 'nullable|boolean',
            'ai_analysis_interval' => 'required|integer|min:5',
            'ai_provider' => 'required|in:groq,openai',
            'groq_model' => 'nullable|string|max:128',
            'openai_api_key' => 'nullable|string|max:500',
        ]);

        $groqModel = trim((string) ($data['groq_model'] ?? ''));
        if ($data['ai_provider'] === 'groq' && $groqModel === '') {
            return back()->withInput()->with('error', 'Enter a Groq model, or switch the provider to OpenAI.');
        }

        $settings->set('ai_auto_analysis', $request->boolean('ai_auto_analysis') ? '1' : '0', 'bool', 'ai');
        $settings->set('ai_analysis_interval', (string) $data['ai_analysis_interval'], 'int', 'ai');
        $settings->set('ai_provider', $data['ai_provider'], 'string', 'ai');
        if ($groqModel !== '') {
            $settings->set('groq_model', $groqModel, 'string', 'ai');
        }

        $openAiKey = trim((string) $request->input('openai_api_key', ''));
        if ($openAiKey !== '') {
            $settings->set('openai_api_key', Crypt::encryptString($openAiKey), 'string', 'ai');
        }

        if ($data['ai_provider'] === 'openai') {
            $message = app(AiProviderService::class)->openAiKey() !== ''
                ? 'AI settings saved. The whole project now uses OpenAI gpt-4o.'
                : 'OpenAI is selected, but no API key is saved yet. Paste it in the OpenAI API key field and save again.';

            return back()->with('success', $message);
        }

        return back()->with('success', 'AI settings saved. The project uses Groq.');
    }

    public function storeStage(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'sort_order' => 'nullable|integer|min:0',
        ]);
        StageTemplate::create($data + ['is_active' => true]);

        return back()->with('success', 'Stage template added.');
    }
}