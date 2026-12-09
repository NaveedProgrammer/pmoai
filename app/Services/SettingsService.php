<?php

namespace App\Services;

use App\Models\Setting;
use App\Support\PmoConstants;
use Illuminate\Support\Facades\Cache;

class SettingsService
{
    public function get(string $key, $default = null)
    {
        $all = $this->all();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public function all(): array
    {
        return Cache::remember('pmo_settings', 300, function () {
            if (! class_exists(Setting::class)) {
                return [];
            }
            try {
                return Setting::query()->pluck('value', 'key')->toArray();
            } catch (\Throwable) {
                return [];
            }
        });
    }

    public function set(string $key, $value, string $type = 'string', string $group = 'general'): void
    {
        Setting::updateOrCreate(['key' => $key], [
            'value' => is_array($value) ? json_encode($value) : (string) $value,
            'type' => $type,
            'group' => $group,
        ]);
        Cache::forget('pmo_settings');
    }

    public function currency(): string
    {
        return $this->get('currency', 'PKR');
    }

    public function priorityWeights(): array
    {
        $json = $this->get('priority_weights');
        if ($json) {
            $decoded = json_decode($json, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        return PmoConstants::DEFAULT_PRIORITY_WEIGHTS;
    }

    public function appName(): string
    {
        return $this->get('app_name', 'PMO AI');
    }

    public function companyName(): string
    {
        return $this->get('company_name', 'PMO AI');
    }
}