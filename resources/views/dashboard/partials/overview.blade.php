@php
    $systemLevelClasses = [
        'success' => [
            'border' => 'border-emerald-500/30',
            'bg' => 'bg-emerald-500/10',
            'text' => 'text-emerald-300',
            'icon' => '✅',
            'glow' => 'shadow-emerald-950/30',
        ],
        'info' => [
            'border' => 'border-cyan-500/30',
            'bg' => 'bg-cyan-500/10',
            'text' => 'text-cyan-300',
            'icon' => '👁️',
            'glow' => 'shadow-cyan-950/30',
        ],
        'warning' => [
            'border' => 'border-yellow-500/30',
            'bg' => 'bg-yellow-500/10',
            'text' => 'text-yellow-300',
            'icon' => '⚠️',
            'glow' => 'shadow-yellow-950/30',
        ],
    ];

    $systemLevel = $systemStatus['level'] ?? 'success';
    $systemClasses = $systemLevelClasses[$systemLevel] ?? $systemLevelClasses['success'];
@endphp

<div class="rounded-2xl border {{ $systemClasses['border'] }} bg-slate-900/80 p-5 shadow-lg {{ $systemClasses['glow'] }}">
    <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
        <div class="space-y-3">
            <div class="flex items-center gap-3">
                <div class="flex h-12 w-12 items-center justify-center rounded-2xl border {{ $systemClasses['border'] }} {{ $systemClasses['bg'] }} text-2xl">
                    {{ $systemClasses['icon'] }}
                </div>

                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500">
                        Stato sistema OmnIa
                    </p>

                    <h3 class="text-xl font-black {{ $systemClasses['text'] }}">
                        {{ $systemStatus['label'] ?? 'Tutto stabile' }}
                    </h3>
                </div>
            </div>

            <p class="max-w-2xl text-sm leading-6 text-slate-300">
                {{ $systemStatus['message'] ?? 'Non ho rilevato anomalie recenti nel sistema.' }}
            </p>

            <div class="flex flex-wrap gap-2">
                <span class="rounded-full border border-red-500/30 bg-red-500/10 px-3 py-1 text-xs font-bold text-red-300">
                    Errori 30m: {{ $systemStatus['recent_errors'] ?? 0 }}
                </span>

                <span class="rounded-full border border-yellow-500/30 bg-yellow-500/10 px-3 py-1 text-xs font-bold text-yellow-300">
                    Warning 30m: {{ $systemStatus['recent_warnings'] ?? 0 }}
                </span>

                <span class="rounded-full border border-slate-700 bg-slate-950 px-3 py-1 text-xs font-bold text-slate-400">
                    Check: {{ ($systemStatus['checked_at'] ?? now())->format('H:i:s') }}
                </span>
            </div>
            <div class="pt-2">
            <button
                type="button"
                id="omnia-system-analysis-btn"
                class="inline-flex items-center justify-center rounded-2xl border border-cyan-500 bg-cyan-500/10 px-4 py-3 text-sm font-bold text-cyan-300 shadow-[0_0_18px_rgba(34,211,238,0.08)] transition hover:bg-cyan-500/20 disabled:cursor-not-allowed disabled:opacity-50"
            >
                Chiedi analisi a OmnIa
            </button>
        </div>

        <div
            id="omnia-system-analysis-card"
            class="hidden rounded-2xl border border-cyan-500/20 bg-slate-950 p-4"
        >
            <div class="mb-3 flex items-center justify-between gap-3">
                <p class="text-xs font-bold uppercase tracking-wide text-cyan-300">
                    Analisi OmnIa
                </p>

                <span
                    id="omnia-system-analysis-model"
                    class="rounded-full border border-slate-700 px-3 py-1 text-xs text-slate-400"
                >
                    AI
                </span>
            </div>

            <div
                id="omnia-system-analysis-response"
                class="whitespace-pre-line text-sm leading-6 text-slate-300"
            ></div>
        </div>
        </div>

        <div class="w-full lg:max-w-md">
            <div class="rounded-2xl border border-slate-800 bg-slate-950 p-4">
                <p class="mb-3 text-xs font-bold uppercase tracking-wide text-slate-500">
                    Ultimi eventi importanti
                </p>

                @if (($systemStatus['latest_important_events'] ?? collect())->isEmpty())
                    <p class="text-sm text-slate-500">
                        Nessun evento critico recente.
                    </p>
                @else
                    <div class="space-y-3">
                        @foreach ($systemStatus['latest_important_events'] as $event)
                            <div class="border-l-2 border-cyan-500/50 pl-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full border border-slate-700 px-2 py-0.5 text-[11px] font-bold text-slate-300">
                                        {{ $event->type }}
                                    </span>

                                    <span class="text-[11px] text-slate-500">
                                        {{ $event->created_at?->format('d/m H:i') }}
                                    </span>
                                </div>

                                <p class="mt-1 line-clamp-2 text-xs leading-5 text-slate-400">
                                    {{ $event->message }}
                                </p>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>