<?php

namespace Database\Seeders;

use App\Models\DashboardMenuItem;
use Illuminate\Database\Seeder;

class DashboardMenuItemSeeder extends Seeder
{
    public function run(): void
    {
        $items = [
            [
                'label' => 'Dispositivi',
                'route_name' => 'dashboard.devices',
                'url_path' => '/dashboard/dispositivi',
                'view_name' => 'dashboard.partials.devices',
                'icon' => '🖥️',
                'sort_order' => 10,
                'active' => true,
            ],
            [
                'label' => 'Sensori',
                'route_name' => 'dashboard.sensors',
                'url_path' => '/dashboard/sensori',
                'view_name' => 'dashboard.partials.sensors',
                'icon' => '🌡️',
                'sort_order' => 20,
                'active' => true,
            ],
            [
                'label' => 'Comandi',
                'route_name' => 'dashboard.commands',
                'url_path' => '/dashboard/comandi',
                'view_name' => 'dashboard.partials.commands',
                'icon' => '⚡',
                'sort_order' => 30,
                'active' => true,
            ],
            [
                'label' => 'Jobs',
                'route_name' => 'dashboard.jobs',
                'url_path' => '/dashboard/jobs',
                'view_name' => 'dashboard.partials.jobs',
                'icon' => '🧠',
                'sort_order' => 40,
                'active' => true,
            ],
            [
                'label' => 'Impostazioni',
                'route_name' => 'dashboard.settings',
                'url_path' => '/dashboard/impostazioni',
                'view_name' => 'dashboard.partials.settings',
                'icon' => '⚙️',
                'sort_order' => 50,
                'active' => true,
            ],
        ];

        foreach ($items as $item) {
            DashboardMenuItem::updateOrCreate(
                ['route_name' => $item['route_name']],
                $item
            );
        }
    }
}