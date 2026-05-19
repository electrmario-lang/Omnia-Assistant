<?php

namespace Database\Seeders;

use App\Models\Device;
use Illuminate\Database\Seeder;

class DeviceSeeder extends Seeder
{
    public function run(): void
    {
        $devices = [
            [
                'name' => 'Raspberry Pi Centrale',
                'type' => 'hub',
                'identifier' => 'omnia_hub_01',
                'status' => 'online',
                'last_seen_at' => now(),
                'active' => true,
            ],
            [
                'name' => 'Sensore Temperatura Soggiorno',
                'type' => 'sensor',
                'identifier' => 'living_room_temp_01',
                'status' => 'offline',
                'last_seen_at' => null,
                'active' => true,
            ],
            [
                'name' => 'Luce Soggiorno',
                'type' => 'light',
                'identifier' => 'living_room_light_01',
                'status' => 'online',
                'last_seen_at' => now(),
                'active' => true,
            ],
        ];

        foreach ($devices as $device) {
            Device::updateOrCreate(
                ['identifier' => $device['identifier']],
                $device
            );
        }
    }
}