<?php

namespace App\Http\Controllers;

use App\Models\OmniaAction;
use App\Services\OmniaActionService;
use Illuminate\Http\RedirectResponse;

class OmniaActionController extends Controller
{
    public function approve(
        OmniaAction $action,
        OmniaActionService $actionService
    ): RedirectResponse {
        if (! $action->isPending()) {
            return back()->withErrors([
                'action' => 'Questa azione non è più in attesa.',
            ]);
        }

        $actionService->approve($action);

        return back()->with('success', 'Azione approvata correttamente.');
    }

    public function cancel(
        OmniaAction $action,
        OmniaActionService $actionService
    ): RedirectResponse {
        if (! $action->isPending() && ! $action->isApproved()) {
            return back()->withErrors([
                'action' => 'Questa azione non può essere annullata.',
            ]);
        }

        $actionService->cancel($action);

        return back()->with('success', 'Azione annullata correttamente.');
    }
}