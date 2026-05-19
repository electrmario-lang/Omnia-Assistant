<?php

namespace App\Services;

use App\Models\OmniaAction;
use App\Models\OmniaEvent;

class OmniaActionService
{
    public function createPendingAction(
        string $type,
        string $title,
        ?string $description = null,
        array $payload = [],
        bool $requiresConfirmation = true,
        ?int $userId = null
    ): OmniaAction {
        $action = OmniaAction::query()->create([
            'user_id' => $userId ?? auth()->id(),
            'type' => $type,
            'status' => OmniaAction::STATUS_PENDING,
            'title' => $title,
            'description' => $description,
            'payload' => $payload,
            'requires_confirmation' => $requiresConfirmation,
        ]);

        OmniaEvent::query()->create([
            'user_id' => $action->user_id,
            'type' => 'action.created',
            'level' => 'info',
            'message' => "Azione preparata: {$action->title}",
            'metadata' => [
                'action_id' => $action->id,
                'action_type' => $action->type,
                'requires_confirmation' => $action->requires_confirmation,
            ],
        ]);

        return $action;
    }

    public function approve(OmniaAction $action): OmniaAction
    {
        $action->update([
            'status' => OmniaAction::STATUS_APPROVED,
            'confirmed_at' => now(),
        ]);

        OmniaEvent::query()->create([
            'user_id' => $action->user_id,
            'type' => 'action.approved',
            'level' => 'success',
            'message' => "Azione approvata: {$action->title}",
            'metadata' => [
                'action_id' => $action->id,
                'action_type' => $action->type,
            ],
        ]);

        return $action;
    }

    public function cancel(OmniaAction $action): OmniaAction
    {
        $action->update([
            'status' => OmniaAction::STATUS_CANCELLED,
        ]);

        OmniaEvent::query()->create([
            'user_id' => $action->user_id,
            'type' => 'action.cancelled',
            'level' => 'warning',
            'message' => "Azione annullata: {$action->title}",
            'metadata' => [
                'action_id' => $action->id,
                'action_type' => $action->type,
            ],
        ]);

        return $action;
    }

    public function markExecuted(OmniaAction $action, array $result = []): OmniaAction
    {
        $action->update([
            'status' => OmniaAction::STATUS_EXECUTED,
            'executed_at' => now(),
            'result' => $result,
        ]);

        OmniaEvent::query()->create([
            'user_id' => $action->user_id,
            'type' => 'action.executed',
            'level' => 'success',
            'message' => "Azione eseguita: {$action->title}",
            'metadata' => [
                'action_id' => $action->id,
                'action_type' => $action->type,
                'result' => $result,
            ],
        ]);

        return $action;
    }

    public function markFailed(OmniaAction $action, string $reason, array $result = []): OmniaAction
    {
        $action->update([
            'status' => OmniaAction::STATUS_FAILED,
            'result' => array_merge($result, [
                'reason' => $reason,
            ]),
        ]);

        OmniaEvent::query()->create([
            'user_id' => $action->user_id,
            'type' => 'action.failed',
            'level' => 'error',
            'message' => "Azione fallita: {$action->title}. Motivo: {$reason}",
            'metadata' => [
                'action_id' => $action->id,
                'action_type' => $action->type,
                'reason' => $reason,
            ],
        ]);

        return $action;
    }
}