<?php

namespace App\Services;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Cache;

class SettingService
{
    public function all(): array
    {
        return Cache::rememberForever('app_settings_all', function () {
            return AppSetting::query()
                ->get()
                ->mapWithKeys(function (AppSetting $setting) {
                    return [
                        $setting->key => [
                            'value' => $setting->value,
                            'type' => $setting->type,
                        ],
                    ];
                })
                ->toArray();
        });
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $settings = $this->all();

        if (! array_key_exists($key, $settings)) {
            return $default;
        }

        return $this->castValue(
            $settings[$key]['value'] ?? null,
            $settings[$key]['type'] ?? 'string'
        );
    }

    public function string(string $key, string $default = ''): string
    {
        return (string) $this->get($key, $default);
    }

    public function boolean(string $key, bool $default = false): bool
    {
        return (bool) $this->get($key, $default);
    }

    public function integer(string $key, int $default = 0): int
    {
        return (int) $this->get($key, $default);
    }

    public function float(string $key, float $default = 0.0): float
    {
        return (float) $this->get($key, $default);
    }

    public function forgetCache(): void
    {
        Cache::forget('app_settings_all');
    }

    private function castValue(mixed $value, string $type): mixed
    {
        return match ($type) {
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $value,
            'float' => (float) $value,
            default => $value,
        };
    }
}