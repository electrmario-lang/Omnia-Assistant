<?php

namespace Database\Seeders;

use App\Models\AppSetting;
use Illuminate\Database\Seeder;

class AppSettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            [
                'key' => 'assistant_name',
                'value' => 'OmnIa',
                'type' => 'string',
                'group' => 'general',
                'label' => 'Nome assistente',
                'description' => 'Nome visualizzato dell’assistente.',
                'is_public' => true,
                'editable' => true,
            ],
            [
                'key' => 'allow_registration',
                'value' => 'false',
                'type' => 'boolean',
                'group' => 'security',
                'label' => 'Registrazione utenti',
                'description' => 'Permette o blocca la registrazione di nuovi utenti.',
                'is_public' => false,
                'editable' => true,
            ],
            [
                'key' => 'security_lockdown',
                'value' => 'true',
                'type' => 'boolean',
                'group' => 'security',
                'label' => 'Modalità sicurezza alta',
                'description' => 'Abilita controlli più restrittivi sul pannello.',
                'is_public' => false,
                'editable' => true,
            ],
            [
                'key' => 'heartbeat_timeout_minutes',
                'value' => '2',
                'type' => 'integer',
                'group' => 'devices',
                'label' => 'Timeout heartbeat dispositivi',
                'description' => 'Minuti dopo i quali un dispositivo viene considerato offline.',
                'is_public' => false,
                'editable' => true,
            ],
            [
                'key' => 'maintenance_mode',
                'value' => 'false',
                'type' => 'boolean',
                'group' => 'system',
                'label' => 'Modalità manutenzione',
                'description' => 'Blocca alcune funzioni non essenziali del pannello.',
                'is_public' => false,
                'editable' => true,
            ],
        ];

        foreach ($settings as $setting) {
            AppSetting::updateOrCreate(
                ['key' => $setting['key']],
                $setting
            );
        }
    }
}