<?php

namespace App\Http\Controllers;

use App\Services\SettingService;
use App\Models\AppSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AppSettingController extends Controller
{
    public function update(Request $request, SettingService $settingService): RedirectResponse
    {
        $settings = AppSetting::query()
            ->where('editable', true)
            ->get();

        foreach ($settings as $setting) {
            $inputName = 'settings.' . $setting->key;

            if ($setting->type === 'boolean') {
                $value = $request->boolean($inputName) ? 'true' : 'false';
            } else {
                $value = $request->input($inputName);
            }

            if ($setting->type === 'integer') {
                $value = (string) max(0, (int) $value);
            }

            if ($setting->type === 'float') {
                $value = (string) (float) $value;
            }

            $setting->update([
                'value' => $value,
            ]);
        }

        $settingService->forgetCache();

        return redirect()
            ->route('dashboard.settings')
            ->with('success', 'Impostazioni aggiornate correttamente.');
    }
}