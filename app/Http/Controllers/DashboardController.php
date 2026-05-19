<?php

namespace App\Http\Controllers;

use App\Services\SettingService;
use App\Models\AppSetting;
use App\Models\Device;
use App\Models\DashboardMenuItem;
use App\Models\OmniaAction;
use App\Models\OmniaMemory;
use App\Models\OmniaEvent;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function show(SettingService $settings): View
    {
        $menuItems = DashboardMenuItem::query()
            ->where('active', true)
            ->orderBy('sort_order')
            ->get();

        $currentRouteName = request()->route()?->getName();

        $currentItem = $menuItems->firstWhere('route_name', $currentRouteName);

        if (! $currentItem) {
            $currentItem = $menuItems->first();
        }

        $devices = collect();

        if ($currentRouteName === 'dashboard.devices') {
            $devices = Device::query()
                ->where('active', true)
                ->orderBy('name')
                ->get();
        }

        $settingsList = collect();

        if ($currentRouteName === 'dashboard.settings') {
            $settingsList = AppSetting::query()
                ->orderBy('group')
                ->orderBy('label')
                ->get()
                ->groupBy('group');
        }
        
        $systemStatus = $this->buildSystemStatus();

        $memories = collect();

        if ($currentRouteName === 'omnia.memories.index') {
            $memories = OmniaMemory::query()
                ->orderByDesc('importance')
                ->orderByDesc('updated_at')
                ->paginate(20);
        }

        $eventType = request()->string('type')->toString();
        $eventLevel = request()->string('level')->toString();
        $eventSearch = request()->string('search')->toString();

        $events = collect();
        $eventTypes = collect();
        $eventLevels = collect();

        $eventStats= [
            'total'=> 0,
            'errors'=>0,
            'warnings'=>0,
            'memories_created'=>0,
            'last_event'=>null,
        ];
        if ($currentRouteName === 'omnia.events.index') {
            $events = OmniaEvent::query()
                ->when($eventType, fn ($query) => $query->where('type', $eventType))
                ->when($eventLevel, fn ($query) => $query->where('level', $eventLevel))
                ->when($eventSearch, function ($query) use ($eventSearch) {
                    $query->where(function ($subQuery) use ($eventSearch) {
                        $subQuery
                            ->where('message', 'like', "%{$eventSearch}%")
                            ->orWhere('type', 'like', "%{$eventSearch}%")
                            ->orWhere('level', 'like', "%{$eventSearch}%");
                    });
                })
                ->latest()
                ->paginate(20)
                ->withQueryString();

            $eventTypes = OmniaEvent::query()
                ->select('type')
                ->distinct()
                ->orderBy('type')
                ->pluck('type');

            $eventLevels = OmniaEvent::query()
                ->select('level')
                ->distinct()
                ->orderBy('level')
                ->pluck('level');
            
            $eventStats = [
            'total' => OmniaEvent::query()->count(),

            'errors' => OmniaEvent::query()
                ->where('level', 'error')
                ->count(),

            'warnings' => OmniaEvent::query()
                ->where('level', 'warning')
                ->count(),

            'memories_created' => OmniaEvent::query()
                ->where('type', 'memory.created')
                ->count(),

            'last_event' => OmniaEvent::query()
                ->latest()
                ->first(),
        ];

        }

        $actions = collect();

        $actionStats = [
            'total' => 0,
            'pending' => 0,
            'approved' => 0,
            'executed' => 0,
            'failed' => 0,
            'cancelled' => 0,
        ];

        if ($currentRouteName === 'omnia.actions.index') {
            $actions = OmniaAction::query()
                ->latest()
                ->paginate(20)
                ->withQueryString();

            $actionStats = [
                'total' => OmniaAction::query()->count(),
                'pending' => OmniaAction::query()->where('status', OmniaAction::STATUS_PENDING)->count(),
                'approved' => OmniaAction::query()->where('status', OmniaAction::STATUS_APPROVED)->count(),
                'executed' => OmniaAction::query()->where('status', OmniaAction::STATUS_EXECUTED)->count(),
                'failed' => OmniaAction::query()->where('status', OmniaAction::STATUS_FAILED)->count(),
                'cancelled' => OmniaAction::query()->where('status', OmniaAction::STATUS_CANCELLED)->count(),
            ];
        }

        return view('dashboard', [
            'menuItems' => $menuItems,
            'currentItem' => $currentItem,
            'pageTitle' => $currentItem?->label ?? 'Dashboard',
            'contentView' => $currentItem?->view_name
            ? (
                str_starts_with($currentItem->view_name, 'dashboard.')
                    ? $currentItem->view_name
                    : 'dashboard.partials.' . $currentItem->view_name
            )
            : 'dashboard.partials.overview',
            'devices' => $devices,
            'settings' => $settingsList,
            'assistantName' => $settings->string('assistant_name', 'OmnIa'),
            'systemStatus'=>$systemStatus,
            'memories' => $memories,

            'events' => $events,
            'types' => $eventTypes,
            'levels' => $eventLevels,
            'selectedType' => $eventType,
            'selectedLevel' => $eventLevel,
            'search' => $eventSearch,
            'eventStats'=> $eventStats,
            'actions' => $actions,
            'actionStats' => $actionStats,
        ]);

        }
        private function buildSystemStatus(): array
        {
            $since = now()->subMinutes(30);

            $recentErrors = OmniaEvent::query()
                ->where('level', 'error')
                ->where('created_at', '>=', $since)
                ->count();

            $recentWarnings = OmniaEvent::query()
                ->where('level', 'warning')
                ->where('created_at', '>=', $since)
                ->count();

            $activeAttentionWarnings = OmniaEvent::query()
                ->where('type', 'system.health.warning')
                ->where('created_at', '>=', now()->subHours(6))
                ->latest()
                ->limit(3)
                ->get();

            $latestImportantEvents = OmniaEvent::query()
                ->where(function ($query) {
                    $query
                        ->whereIn('level', ['error', 'warning'])
                        ->orWhere('type', 'system.health.warning');
                })
                ->latest()
                ->limit(3)
                ->get();

            $status = 'stable';
            $label = 'Tutto stabile';
            $message = 'Non ho rilevato anomalie recenti nel sistema.';
            $level = 'success';

            if ($recentErrors > 0 || $activeAttentionWarnings->isNotEmpty()) {
                $status = 'attention';
                $label = 'Attenzione richiesta';
                $message = "Ho rilevato {$recentErrors} errori e {$recentWarnings} warning negli ultimi 30 minuti.";
                $level = 'warning';
            } elseif ($recentWarnings > 0) {
                $status = 'watch';
                $label = 'Da monitorare';
                $message = "Ho rilevato {$recentWarnings} warning negli ultimi 30 minuti.";
                $level = 'info';
            }

            return [
                'status' => $status,
                'label' => $label,
                'message' => $message,
                'level' => $level,
                'recent_errors' => $recentErrors,
                'recent_warnings' => $recentWarnings,
                'active_attention_warnings' => $activeAttentionWarnings,
                'latest_important_events' => $latestImportantEvents,
                'checked_at' => now(),
            ];
        }

}