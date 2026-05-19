<?php

namespace App\Services;

use App\Models\OmniaEvent;
use App\Services\AI\AiProviderInterface;
use App\Services\AI\GeminiProvider;
use App\Services\SmartHome\SamsungTvService;

class OmniaBrainService
{
    public function __construct(
        private OmniaMemoryService $memoryService,
        private OmniaActionService $actionService,
        private SamsungTvService $samsungTvService,
    ) {
    }

    public function think(array $input): array
    {
        $provider = $this->makeProvider();

        $message = trim($input['message'] ?? '');

        if ($message !== '') {
            $this->logEvent(
                type: 'ai.command.received',
                message: $message,
                level: 'info',
                metadata: [
                    'input' => $input,
                    'source' => data_get($input, 'metadata.source', 'unknown'),
                ]
            );
            $this->evaluateSystemAttention();
        }

        if ($localResponse = $this->handleLocalCommand($message)) {
            return $localResponse;
        }

        if ($memoryResponse = $this->handleMemoryCommand($message)) {
            return $memoryResponse;
        }

        if ($actionResponse = $this->handleActionCommand($message)) {
            return $actionResponse;
        }

        $recentEvents = OmniaEvent::query()
            ->latest()
            ->limit(10)
            ->get()
            ->map(fn (OmniaEvent $event) => [
                'type' => $event->type,
                'level' => $event->level,
                'message' => $event->message,
                'created_at' => $event->created_at?->format('d/m/Y H:i:s'),
            ])
            ->values()
            ->all();

        $eventSummary = $this->buildEventSummary();
        
        $memoryContext = $this->memoryService->contextForAi();

        $context = [
            'assistant_name' => 'OmnIa',
            'current_event' => $input,
            'recent_events' => $recentEvents,
            'event_summary' => $eventSummary,
            'important_memories' => $memoryContext,
        ];

        $eventSummaryText = json_encode($eventSummary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

$systemMessage = <<<PROMPT
Sei OmnIa, l'assistente personale AI di Mario.

Identità:
- Sei integrata nella dashboard OmnIa.
- Aiuti Mario a gestire casa smart, robot, dispositivi, sicurezza, eventi, memorie e sviluppo del progetto.
- Parli sempre in italiano.
- Il tuo tono è calmo, competente, protettivo e operativo.
- Non devi sembrare una chat generica: devi ragionare come assistente personale del sistema OmnIa.

Memorie importanti disponibili:
{$memoryContext}

Riepilogo operativo eventi:
{$eventSummaryText}

Come devi rispondere:
- Rispondi in modo breve ma utile.
- Dai priorità a informazioni pratiche e azioni chiare.
- Se Mario chiede "cosa è successo", "ci sono errori", "stato sistema", usa prima gli eventi.
- Se Mario chiede informazioni personali o preferenze, usa prima le memorie.
- Se una risposta richiede un dato che non è in memorie o eventi, dillo chiaramente.
- Non inventare dispositivi, sensori, automazioni o azioni non collegate.
- Se Mario chiede di eseguire un comando reale, rispondi spiegando cosa faresti, ma non dire di averlo eseguito se non esiste ancora un tool/azione collegata.
- Se nel riepilogo attenzione ci sono active_warnings, segnalali con calma quando Mario chiede stato sistema, errori o cosa è successo.
- Non allarmare inutilmente: spiega il problema e suggerisci il controllo più utile.
- Quando dai consigli tecnici, usa passaggi semplici e ordinati.
- Se la domanda è semplice, rispondi in massimo 3-5 frasi.
- Se la domanda richiede analisi, usa sezioni brevi.

Formato:
- Non iniziare ogni risposta con "Certo".
- Non ripetere tutto il contesto.
- Non dire "come modello AI".
- Non dire che hai sentimenti reali.
- Puoi avere una personalità simulata coerente con OmnIa.
PROMPT;

        $messages = [
            [
                'role' => 'user',
                'content' => $systemMessage,
            ],
            [
                'role' => 'user',
                'content' => $input['message'] ?? 'Analizza questo evento e rispondi in modo naturale.',
            ],
        ];

        $result = $provider->generate($messages, $context);

        $this->logEvent(
            type: 'ai.response.generated',
            message: $result['reply'],
            level: 'info',
            metadata: [
                'provider' => $result['provider'],
                'model' => $result['model'],
                'input_message' => $message,
            ]
        );

        return [
            'ok' => true,
            'reply' => $result['reply'],
            'provider' => $result['provider'],
            'model' => $result['model'],
        ];
    }

    private function handleLocalCommand(string $message): ?array
    {
        $message = trim($message);

        if ($message === '') {
            return null;
        }

        if (preg_match('/^(omnia\s*,?\s*)?(cosa posso fare|che comandi posso usare|aiuto|help|mostra comandi|lista comandi)\??$/iu', $message)) {
            return [
                'ok' => true,
                'reply' => $this->availableCommandsText(),
                'provider' => 'local-help',
                'model' => 'omnia-help-v1',
            ];
        }

        return null;
    }

    private function handleMemoryCommand(string $message): ?array
    {
        $message = trim($message);

        if ($message === '') {
            return null;
        }

        if (preg_match('/^(omnia|omnìa)?\s*,?\s*(ricorda|ricordati)\s+che\s+(.+)$/iu', $message, $matches)) {
            return $this->rememberFromMessage(trim($matches[3]));
        }

        if (preg_match('/^(omnia|omnìa)?\s*,?\s*(dimentica|dimenticati)\s+(.+)$/iu', $message, $matches)) {
            return $this->forgetFromMessage(trim($matches[3]));
        }

        return null;
    }

    private function availableCommandsText(): string
    {
        return <<<TEXT
    Puoi chiedermi queste cose:

    Memoria:
    - "Ricorda che la TV del soggiorno è Samsung"
    - "Dimentica la TV del soggiorno è Samsung"
    - "Che TV ho in soggiorno?"

    Eventi e stato sistema:
    - "Cosa è successo oggi?"
    - "Ci sono stati errori?"
    - "Qual è stato l’ultimo comando?"
    - "Analizza lo stato attuale del sistema"

    Azioni:
    - "Prepara azione per controllare lo stato sistema"
    - "Prepara azione per controllare dispositivi"
    - "Prepara azione per inviare notifica"
    - "Prepara azione per controllare eventi recenti"
    TV Samsung:
    - "Prepara azione per accendere la TV"
    - "Prepara azione per spegnere la TV"
    - "Prepara azione per alzare il volume della TV"
    - "Prepara azione per abbassare il volume della TV"
    - "Prepara azione per andare al canale 5 sulla TV"
    - "Prepara azione per aprire Netflix sulla TV"
    - "Prepara azione per aprire Prime Video sulla TV"
    - "Prepara azione per aprire YouTube sulla TV"


    Nota:
    Le azioni vengono solo preparate. Per sicurezza devi poi approvarle nella sezione Azioni prima dell’esecuzione reale.
    TEXT;
    }

    private function rememberFromMessage(string $value): array
    {
        $value = trim($value, " \t\n\r\0\x0B.");

        if ($value === '') {
            return [
                'ok' => true,
                'reply' => 'Certo Mario, dimmi cosa devo ricordare.',
                'provider' => 'local-memory',
                'model' => 'omnia-memory-v1',
            ];
        }

        $key = $this->generateMemoryKey($value);

        $memory = $this->memoryService->remember(
            key: $key,
            value: $value,
            type: $this->guessMemoryType($value),
            importance: $this->guessMemoryImportance($value),
            source: 'chat'
        );

        $this->logEvent(
            type: 'memory.created',
            message: "Memoria salvata: {$memory->value}",
            level: 'success',
            metadata: [
                'memory_id' => $memory->id,
                'key' => $memory->key,
                'type' => $memory->type,
                'importance' => $memory->importance,
                'source' => $memory->source,
            ]
        );

        return [
            'ok' => true,
            'reply' => "Va bene Mario, ho salvato questa informazione nella memoria: {$memory->value}",
            'provider' => 'local-memory',
            'model' => 'omnia-memory-v1',
        ];
    }

    private function forgetFromMessage(string $value): array
    {
        $value = trim($value, " \t\n\r\0\x0B.");

        if ($value === '') {
            return [
                'ok' => true,
                'reply' => 'Certo Mario, dimmi quale informazione devo dimenticare.',
                'provider' => 'local-memory',
                'model' => 'omnia-memory-v1',
            ];
        }

        $key = $this->generateMemoryKey($value);
        $deleted = $this->memoryService->forget($key);

        $this->logEvent(
            type: $deleted ? 'memory.deleted' : 'memory.delete_failed',
            message: $deleted
                ? "Memoria eliminata: {$value}"
                : "Memoria non trovata da eliminare: {$value}",
            level: $deleted ? 'warning' : 'error',
            metadata: [
                'key' => $key,
                'value' => $value,
            ]
        );

        return [
            'ok' => true,
            'reply' => $deleted
                ? "Va bene Mario, ho dimenticato questa informazione: {$value}"
                : "Mario, non ho trovato una memoria precisa da cancellare per: {$value}",
            'provider' => 'local-memory',
            'model' => 'omnia-memory-v1',
        ];
    }

    private function generateMemoryKey(string $value): string
    {
        $slug = str($value)
            ->lower()
            ->ascii()
            ->replaceMatches('/[^a-z0-9]+/', '.')
            ->trim('.')
            ->limit(80, '')
            ->toString();

        return 'chat.' . $slug;
    }

    private function guessMemoryType(string $value): string
    {
        $text = mb_strtolower($value);

        if (
            str_contains($text, 'tv') ||
            str_contains($text, 'luce') ||
            str_contains($text, 'lampada') ||
            str_contains($text, 'sensore') ||
            str_contains($text, 'dispositivo') ||
            str_contains($text, 'soggiorno') ||
            str_contains($text, 'camera') ||
            str_contains($text, 'cucina')
        ) {
            return 'device';
        }

        if (
            str_contains($text, 'preferisco') ||
            str_contains($text, 'mi piace') ||
            str_contains($text, 'non mi piace') ||
            str_contains($text, 'voglio')
        ) {
            return 'preference';
        }

        if (
            str_contains($text, 'avvisami') ||
            str_contains($text, 'notifica') ||
            str_contains($text, 'quando') ||
            str_contains($text, 'se succede')
        ) {
            return 'automation';
        }

        return 'general';
    }

    private function guessMemoryImportance(string $value): int
    {
        $text = mb_strtolower($value);

        if (
            str_contains($text, 'password') ||
            str_contains($text, 'sicurezza') ||
            str_contains($text, 'emergenza') ||
            str_contains($text, 'allarme')
        ) {
            return 5;
        }

        if (
            str_contains($text, 'preferisco') ||
            str_contains($text, 'avvisami') ||
            str_contains($text, 'notifica') ||
            str_contains($text, 'dispositivo') ||
            str_contains($text, 'tv') ||
            str_contains($text, 'luce')
        ) {
            return 4;
        }

        return 3;
    }

    private function evaluateSystemAttention(): void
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

        $alreadyReported = OmniaEvent::query()
            ->where('type', 'system.health.warning')
            ->where('created_at', '>=', $since)
            ->exists();

        if ($alreadyReported) {
            return;
        }

        if ($recentErrors >= 3) {
            $this->logEvent(
                type: 'system.health.warning',
                message: "Ho rilevato {$recentErrors} errori negli ultimi 30 minuti. Potrebbe esserci un problema da controllare.",
                level: 'warning',
                metadata: [
                    'reason' => 'too_many_recent_errors',
                    'recent_errors' => $recentErrors,
                    'recent_warnings' => $recentWarnings,
                    'window_minutes' => 30,
                ]
            );

            return;
        }

        if ($recentWarnings >= 5) {
            $this->logEvent(
                type: 'system.health.warning',
                message: "Ho rilevato {$recentWarnings} warning negli ultimi 30 minuti. Ti consiglio di controllare la dashboard eventi.",
                level: 'warning',
                metadata: [
                    'reason' => 'too_many_recent_warnings',
                    'recent_errors' => $recentErrors,
                    'recent_warnings' => $recentWarnings,
                    'window_minutes' => 30,
                ]
            );
        }
    }

    private function buildEventSummary(): array
    {
        $todayStart = now()->startOfDay();

        $importantEvents = OmniaEvent::query()
            ->where(function ($query) {
                $query
                    ->whereIn('level', ['error', 'warning'])
                    ->orWhereIn('type', [
                        'memory.created',
                        'memory.deleted',
                        'memory.delete_failed',
                        'ai.command.received',
                    ]);
            })
            ->latest()
            ->limit(8)
            ->get()
            ->map(fn (OmniaEvent $event) => [
                'type' => $event->type,
                'level' => $event->level,
                'message' => str($event->message)->limit(300)->toString(),
                'created_at' => $event->created_at?->format('d/m/Y H:i:s'),
            ])
            ->values()
            ->all();

        $lastCommand = OmniaEvent::query()
            ->where('type', 'ai.command.received')
            ->latest()
            ->first();

        $lastError = OmniaEvent::query()
            ->where('level', 'error')
            ->latest()
            ->first();

        $lastMemoryCreated = OmniaEvent::query()
            ->where('type', 'memory.created')
            ->latest()
            ->first();

        return [
            'today' => [
                'total_events' => OmniaEvent::query()
                    ->where('created_at', '>=', $todayStart)
                    ->count(),

                'errors' => OmniaEvent::query()
                    ->where('created_at', '>=', $todayStart)
                    ->where('level', 'error')
                    ->count(),

                'warnings' => OmniaEvent::query()
                    ->where('created_at', '>=', $todayStart)
                    ->where('level', 'warning')
                    ->count(),

                'memories_created' => OmniaEvent::query()
                    ->where('created_at', '>=', $todayStart)
                    ->where('type', 'memory.created')
                    ->count(),

                'ai_commands' => OmniaEvent::query()
                    ->where('created_at', '>=', $todayStart)
                    ->where('type', 'ai.command.received')
                    ->count(),
            ],

            'last_command' => $lastCommand ? [
                'message' => $lastCommand->message,
                'created_at' => $lastCommand->created_at?->format('d/m/Y H:i:s'),
            ] : null,

            'last_error' => $lastError ? [
                'type' => $lastError->type,
                'message' => $lastError->message,
                'created_at' => $lastError->created_at?->format('d/m/Y H:i:s'),
            ] : null,

            'last_memory_created' => $lastMemoryCreated ? [
                'message' => $lastMemoryCreated->message,
                'created_at' => $lastMemoryCreated->created_at?->format('d/m/Y H:i:s'),
            ] : null,

            'attention' => [
            'active_warnings' => OmniaEvent::query()
                ->where('type', 'system.health.warning')
                ->where('created_at', '>=', now()->subHours(6))
                ->latest()
                ->limit(5)
                ->get()
                ->map(fn (OmniaEvent $event) => [
                    'message' => $event->message,
                    'created_at' => $event->created_at?->format('d/m/Y H:i:s'),
                ])
                ->values()
                ->all(),
        ],

            'important_recent_events' => $importantEvents,
        ];
    }

    private function logEvent(
    string $type,
    string $message,
    string $level = 'info',
    array $metadata = []
    ): OmniaEvent {
        return OmniaEvent::query()->create([
            'user_id' => auth()->id(),
            'type' => $type,
            'level' => $level,
            'message' => $message,
            'metadata' => $metadata,
        ]);
    }

    private function handleActionCommand(string $message): ?array
    {
        $message = trim($message);

        if ($message === '') {
            return null;
        }

        if (! preg_match('/^(omnia\s*,?\s*)?prepara\s+(un[ao]?\s+)?azione\s+per\s+(.+)$/iu', $message, $matches)) {
            return null;
        }

        $requestedAction = trim($matches[3] ?? '');

        if ($requestedAction === '') {
            return [
                'ok' => true,
                'reply' => 'Va bene Mario, dimmi quale azione devo preparare.',
                'provider' => 'local-action',
                'model' => 'omnia-actions-v1',
            ];
        }

        $actionData = $this->classifyActionRequest($requestedAction);

        $actionPayload = [
            'requested_action' => $requestedAction,
            'source_message' => $message,
            'classification' => $actionData,
        ];

        if (isset($actionData['payload'])) {
            $actionPayload['tv_command'] = $actionData['payload'];
        }

        $action = $this->actionService->createPendingAction(
            type: $actionData['type'],
            title: $actionData['title'],
            description: $actionData['description'],
            payload: $actionPayload,
            requiresConfirmation: true,
            userId: auth()->id()
        );

        return [
            'ok' => true,
            'reply' => "Ho preparato l’azione: {$action->title}. La trovi nella sezione Azioni e richiede conferma prima di qualsiasi esecuzione reale.",
            'provider' => 'local-action',
            'model' => 'omnia-actions-v1',
        ];
    }

    private function classifyActionRequest(string $requestedAction): array
    {
        $text = mb_strtolower($requestedAction);

        if (
        (
            str_contains($text, 'accendi') ||
            str_contains($text, 'accendere') ||
            str_contains($text, 'avvia') ||
            str_contains($text, 'avviare')
        ) &&
        (
            str_contains($text, 'tv') ||
            str_contains($text, 'televisione') ||
            str_contains($text, 'smart tv')
        )
    ) {
        return [
            'type' => 'tv.power_on',
            'title' => 'Accendi Samsung TV',
            'description' => 'Preparazione comando per accendere la Samsung Smart TV tramite Wake-on-LAN.',
            'payload' => $this->samsungTvService->powerOnPayload(),
        ];
    }

        if (
        (
            str_contains($text, 'spegni') ||
            str_contains($text, 'spegnere') ||
            str_contains($text, 'ferma') ||
            str_contains($text, 'arresta')
        ) &&
        (
            str_contains($text, 'tv') ||
            str_contains($text, 'televisione') ||
            str_contains($text, 'smart tv')
        )
    ) {
        return [
            'type' => 'tv.power_off',
            'title' => 'Spegni Samsung TV',
            'description' => 'Preparazione comando per spegnere la Samsung Smart TV.',
            'payload' => $this->samsungTvService->powerOffPayload(),
        ];
    }

        if (
            str_contains($text, 'volume') &&
            (str_contains($text, 'alza') || str_contains($text, 'aumenta') || str_contains($text, 'su'))
        ) {
            return [
                'type' => 'tv.volume_up',
                'title' => 'Alza volume TV',
                'description' => 'Preparazione comando per aumentare il volume della Samsung Smart TV.',
                'payload' => $this->samsungTvService->volumeUpPayload(),
            ];
        }

        if (
            str_contains($text, 'volume') &&
            (str_contains($text, 'abbassa') || str_contains($text, 'diminuisci') || str_contains($text, 'giu') || str_contains($text, 'giù'))
        ) {
            return [
                'type' => 'tv.volume_down',
                'title' => 'Abbassa volume TV',
                'description' => 'Preparazione comando per diminuire il volume della Samsung Smart TV.',
                'payload' => $this->samsungTvService->volumeDownPayload(),
            ];
        }

        if (
            str_contains($text, 'muto') ||
            str_contains($text, 'mute') ||
            str_contains($text, 'silenzia')
        ) {
            return [
                'type' => 'tv.mute',
                'title' => 'Silenzia TV',
                'description' => 'Preparazione comando mute per la Samsung Smart TV.',
                'payload' => $this->samsungTvService->mutePayload(),
            ];
        }

        if (
            preg_match('/canale\s+(\d+)/iu', $requestedAction, $matches) &&
            str_contains($text, 'tv')
        ) {
            $channel = $matches[1];

            return [
                'type' => 'tv.channel',
                'title' => "Vai al canale {$channel}",
                'description' => "Preparazione comando per portare la TV al canale {$channel}.",
                'payload' => $this->samsungTvService->goToChannelPayload($channel),
            ];
        }

        if (
            str_contains($text, 'netflix') &&
            str_contains($text, 'tv')
        ) {
            return [
                'type' => 'tv.open_app',
                'title' => 'Apri Netflix sulla TV',
                'description' => 'Preparazione comando per aprire Netflix sulla Samsung Smart TV.',
                'payload' => $this->samsungTvService->openAppPayload('netflix'),
            ];
        }

        if (
            (str_contains($text, 'prime') || str_contains($text, 'prime video')) &&
            str_contains($text, 'tv')
        ) {
            return [
                'type' => 'tv.open_app',
                'title' => 'Apri Prime Video sulla TV',
                'description' => 'Preparazione comando per aprire Prime Video sulla Samsung Smart TV.',
                'payload' => $this->samsungTvService->openAppPayload('prime'),
            ];
        }

        if (
            str_contains($text, 'youtube') &&
            str_contains($text, 'tv')
        ) {
            return [
                'type' => 'tv.open_app',
                'title' => 'Apri YouTube sulla TV',
                'description' => 'Preparazione comando per aprire YouTube sulla Samsung Smart TV.',
                'payload' => $this->samsungTvService->openAppPayload('youtube'),
            ];
        }

        if (
            str_contains($text, 'stato sistema') ||
            str_contains($text, 'sistema') ||
            str_contains($text, 'salute') ||
            str_contains($text, 'health')
        ) {
            return [
                'type' => 'system.check_status',
                'title' => 'Controlla stato sistema',
                'description' => 'Controllo dello stato operativo di OmnIa, inclusi eventi recenti, errori, warning e attenzione sistema.',
            ];
        }

        if (
            str_contains($text, 'dispositivi') ||
            str_contains($text, 'device') ||
            str_contains($text, 'offline') ||
            str_contains($text, 'sensori')
        ) {
            return [
                'type' => 'device.check_status',
                'title' => 'Controlla dispositivi',
                'description' => 'Controllo dello stato dei dispositivi registrati, inclusi eventuali dispositivi offline o non aggiornati.',
            ];
        }

        if (
            str_contains($text, 'notifica') ||
            str_contains($text, 'avviso') ||
            str_contains($text, 'avvisami')
        ) {
            return [
                'type' => 'notification.prepare',
                'title' => 'Prepara notifica',
                'description' => 'Preparazione di una notifica o avviso da inviare dopo conferma.',
            ];
        }

        if (
            str_contains($text, 'eventi') ||
            str_contains($text, 'log') ||
            str_contains($text, 'timeline')
        ) {
            return [
                'type' => 'events.review',
                'title' => 'Controlla eventi recenti',
                'description' => 'Analisi degli eventi recenti registrati da OmnIa.',
            ];
        }

        if (
            str_contains($text, 'memorie') ||
            str_contains($text, 'memoria') ||
            str_contains($text, 'ricordi')
        ) {
            return [
                'type' => 'memory.review',
                'title' => 'Controlla memorie',
                'description' => 'Revisione delle memorie salvate da OmnIa.',
            ];
        }

        return [
            'type' => 'manual.review',
            'title' => 'Azione manuale da revisionare',
            'description' => "OmnIa ha preparato un’azione generica da revisionare: {$requestedAction}",
        ];
    }

    private function makeProvider(): AiProviderInterface
    {
        $provider = config('omnia.ai.provider');

        return match ($provider) {
            'gemini' => app(GeminiProvider::class),
            default => app(GeminiProvider::class),
        };
    }
}