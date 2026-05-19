<?php

namespace App\Http\Controllers;

use App\Models\OmniaMemory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OmniaMemoryController extends Controller
{
    public function index(): View
    {
        $memories = OmniaMemory::query()
            ->orderByDesc('importance')
            ->orderByDesc('updated_at')
            ->paginate(20);

        return view('dashboard.partials.memories', [
            'memories' => $memories,
        ]);
    }

    public function update(Request $request, OmniaMemory $memory): RedirectResponse
    {
        $validated = $request->validate([
            'key' => ['required', 'string', 'max:120', 'unique:omnia_memories,key,' . $memory->id],
            'value' => ['required', 'string', 'max:5000'],
            'type' => ['required', 'string', 'max:50'],
            'importance' => ['required', 'integer', 'min:1', 'max:5'],
        ]);

        $memory->update($validated);

        return back()->with('success', 'Memoria aggiornata correttamente.');
    }

    public function destroy(OmniaMemory $memory): RedirectResponse
    {
        $memory->delete();

        return back()->with('success', 'Memoria eliminata correttamente.');
    }
}