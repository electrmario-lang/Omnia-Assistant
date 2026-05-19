<?php

namespace App\Http\Controllers;

use App\Models\OmniaEvent;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OmniaEventController extends Controller
{
    public function index(Request $request): View
    {
        $type = $request->string('type')->toString();
        $level = $request->string('level')->toString();
        $search = $request->string('search')->toString();

        $events = OmniaEvent::query()
            ->when($type, function ($query) use ($type) {
                $query->where('type', $type);
            })
            ->when($level, function ($query) use ($level) {
                $query->where('level', $level);
            })
            ->when($search, function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('message', 'like', "%{$search}%")
                        ->orWhere('type', 'like', "%{$search}%")
                        ->orWhere('level', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $types = OmniaEvent::query()
            ->select('type')
            ->distinct()
            ->orderBy('type')
            ->pluck('type');

        $levels = OmniaEvent::query()
            ->select('level')
            ->distinct()
            ->orderBy('level')
            ->pluck('level');

        return view('dashboard.partials.events', [
            'events' => $events,
            'types' => $types,
            'levels' => $levels,
            'selectedType' => $type,
            'selectedLevel' => $level,
            'search' => $search,
        ]);
    }
}