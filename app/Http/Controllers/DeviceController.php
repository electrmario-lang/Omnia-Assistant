<?php

namespace App\Http\Controllers;

use App\Models\Device;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeviceController extends Controller
{
    public function create(): View
    {
        return view('devices.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'max:100'],
            'identifier' => ['required', 'string', 'max:255', 'unique:devices,identifier'],
            'status' => ['required', 'string', 'in:online,offline,maintenance'],
            'active' => ['nullable', 'boolean'],
        ]);

        Device::create([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'identifier' => $validated['identifier'],
            'status' => $validated['status'],
            'active' => $request->boolean('active'),
            'last_seen_at' => $validated['status'] === 'online' ? now() : null,
        ]);

        return redirect()
            ->route('dashboard.devices')
            ->with('success', 'Dispositivo aggiunto correttamente.');
    }

    public function edit(Device $device): View
    {
        return view('devices.edit', [
            'device' => $device,
        ]);
    }

    public function update(Request $request, Device $device): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'max:100'],
            'identifier' => ['required', 'string', 'max:255', 'unique:devices,identifier,' . $device->id],
            'status' => ['required', 'string', 'in:online,offline,maintenance'],
            'active' => ['nullable', 'boolean'],
        ]);

        $device->update([
            'name' => $validated['name'],
            'type' => $validated['type'],
            'identifier' => $validated['identifier'],
            'status' => $validated['status'],
            'active' => $request->boolean('active'),
            'last_seen_at' => $validated['status'] === 'online' ? now() : $device->last_seen_at,
        ]);

        return redirect()
            ->route('dashboard.devices')
            ->with('success', 'Dispositivo aggiornato correttamente.');
    }

    public function deactivate(Device $device): RedirectResponse
    {
        $device->update([
            'active' => false,
            'status' => 'offline',
        ]);

        return redirect()
            ->route('dashboard.devices')
            ->with('success', 'Dispositivo disattivato correttamente.');
    }
    
    public function inactive(): View
    {
        $devices = Device::query()
            ->where('active', false)
            ->orderByDesc('updated_at')
            ->get();

        return view('devices.inactive', [
            'devices' => $devices,
        ]);
    }

    public function activate(Device $device): RedirectResponse
    {
        $device->update([
            'active' => true,
            'status' => 'offline',
        ]);

        return redirect()
            ->route('devices.inactive')
            ->with('success', 'Dispositivo riattivato correttamente.');
    }
}

