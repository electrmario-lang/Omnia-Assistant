<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-cyan-300">
                Azioni OmnIa
            </h1>

            <p class="mt-1 text-sm text-slate-400">
                Qui trovi le azioni preparate da OmnIa prima dell’esecuzione reale.
            </p>
        </div>
    </div>

    @if (session('success'))
        <div class="rounded-2xl border border-emerald-500/40 bg-emerald-500/10 p-4 text-sm font-bold text-emerald-300">
            {{ session('success') }}
        </div>
    @endif

    @if ($errors->any())
        <div class="rounded-2xl border border-red-500/40 bg-red-500/10 p-4 text-sm font-bold text-red-300">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-6">
        <div class="rounded-2xl border border-cyan-500/20 bg-slate-900/80 p-4 shadow-lg">
            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Totali</p>
            <p class="mt-2 text-2xl font-black text-cyan-300">{{ $actionStats['total'] ?? 0 }}</p>
        </div>

        <div class="rounded-2xl border border-yellow-500/20 bg-slate-900/80 p-4 shadow-lg">
            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Pending</p>
            <p class="mt-2 text-2xl font-black text-yellow-300">{{ $actionStats['pending'] ?? 0 }}</p>
        </div>

        <div class="rounded-2xl border border-sky-500/20 bg-slate-900/80 p-4 shadow-lg">
            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Approved</p>
            <p class="mt-2 text-2xl font-black text-sky-300">{{ $actionStats['approved'] ?? 0 }}</p>
        </div>

        <div class="rounded-2xl border border-emerald-500/20 bg-slate-900/80 p-4 shadow-lg">
            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Executed</p>
            <p class="mt-2 text-2xl font-black text-emerald-300">{{ $actionStats['executed'] ?? 0 }}</p>
        </div>

        <div class="rounded-2xl border border-red-500/20 bg-slate-900/80 p-4 shadow-lg">
            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Failed</p>
            <p class="mt-2 text-2xl font-black text-red-300">{{ $actionStats['failed'] ?? 0 }}</p>
        </div>

        <div class="rounded-2xl border border-slate-700 bg-slate-900/80 p-4 shadow-lg">
            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Cancelled</p>
            <p class="mt-2 text-2xl font-black text-slate-300">{{ $actionStats['cancelled'] ?? 0 }}</p>
        </div>
    </div>

    <div class="rounded-2xl border border-cyan-500/20 bg-slate-900/80 p-5 shadow-lg">
        <div class="mb-4 flex items-center justify-between gap-3">
            <h2 class="text-lg font-bold text-slate-100">
                Azioni registrate
            </h2>

            <span class="rounded-full border border-cyan-500/40 bg-cyan-500/10 px-3 py-1 text-xs font-bold text-cyan-300">
                {{ $actions->total() }} azioni
            </span>
        </div>

        @if ($actions->isEmpty())
            <div class="rounded-2xl border border-slate-800 bg-slate-950 p-6 text-center text-sm text-slate-400">
                OmnIa non ha ancora preparato azioni.
            </div>
        @else
            <div class="space-y-4">
                @foreach ($actions as $action)
                    @php
                        $statusClasses = [
                            'pending' => 'border-yellow-500/40 bg-yellow-500/10 text-yellow-300',
                            'approved' => 'border-sky-500/40 bg-sky-500/10 text-sky-300',
                            'executed' => 'border-emerald-500/40 bg-emerald-500/10 text-emerald-300',
                            'failed' => 'border-red-500/40 bg-red-500/10 text-red-300',
                            'cancelled' => 'border-slate-500/40 bg-slate-500/10 text-slate-300',
                        ];

                        $statusClass = $statusClasses[$action->status] ?? 'border-slate-500/40 bg-slate-500/10 text-slate-300';
                    @endphp

                    <div class="rounded-2xl border border-slate-800 bg-slate-950 p-4">
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
                            <div class="space-y-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full border border-slate-700 px-3 py-1 text-xs font-bold text-slate-300">
                                        {{ $action->type }}
                                    </span>

                                    <span class="rounded-full border px-3 py-1 text-xs font-bold {{ $statusClass }}">
                                        {{ $action->status }}
                                    </span>

                                    @if ($action->requires_confirmation)
                                        <span class="rounded-full border border-cyan-500/40 bg-cyan-500/10 px-3 py-1 text-xs font-bold text-cyan-300">
                                            richiede conferma
                                        </span>
                                    @endif

                                    <span class="text-xs text-slate-500">
                                        {{ $action->created_at?->format('d/m/Y H:i:s') }}
                                    </span>
                                </div>

                                <div>
                                    <h3 class="text-lg font-bold text-slate-100">
                                        {{ $action->title }}
                                    </h3>

                                    @if ($action->description)
                                        <p class="mt-1 text-sm leading-6 text-slate-400">
                                            {{ $action->description }}
                                        </p>
                                    @endif
                                </div>
                            </div>

                            <div class="flex flex-wrap gap-2">
                                @if ($action->status === \App\Models\OmniaAction::STATUS_PENDING)
                                    <form method="POST" action="{{ route('omnia.actions.approve', $action) }}">
                                        @csrf

                                        <button
                                            type="submit"
                                            class="rounded-2xl border border-emerald-500 bg-emerald-500/10 px-4 py-2 text-sm font-bold text-emerald-300 transition hover:bg-emerald-500/20"
                                        >
                                            Approva
                                        </button>
                                    </form>

                                    <form method="POST" action="{{ route('omnia.actions.cancel', $action) }}">
                                        @csrf

                                        <button
                                            type="submit"
                                            class="rounded-2xl border border-red-500/60 px-4 py-2 text-sm font-bold text-red-300 transition hover:bg-red-500/10"
                                            onclick="return confirm('Vuoi annullare questa azione?')"
                                        >
                                            Annulla
                                        </button>
                                    </form>
                                @elseif ($action->status === \App\Models\OmniaAction::STATUS_APPROVED)
                                    <form method="POST" action="{{ route('omnia.actions.cancel', $action) }}">
                                        @csrf

                                        <button
                                            type="submit"
                                            class="rounded-2xl border border-red-500/60 px-4 py-2 text-sm font-bold text-red-300 transition hover:bg-red-500/10"
                                            onclick="return confirm('Vuoi annullare questa azione approvata?')"
                                        >
                                            Annulla
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        @if (! empty($action->payload))
                            <details class="mt-4 rounded-xl border border-slate-800 bg-slate-900">
                                <summary class="cursor-pointer px-4 py-3 text-xs font-bold uppercase tracking-wide text-slate-400">
                                    Payload
                                </summary>

                                <pre class="overflow-auto border-t border-slate-800 p-4 text-xs leading-5 text-slate-300">{{ json_encode($action->payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            </details>
                        @endif

                        @if (! empty($action->result))
                            <details class="mt-4 rounded-xl border border-slate-800 bg-slate-900">
                                <summary class="cursor-pointer px-4 py-3 text-xs font-bold uppercase tracking-wide text-slate-400">
                                    Risultato
                                </summary>

                                <pre class="overflow-auto border-t border-slate-800 p-4 text-xs leading-5 text-slate-300">{{ json_encode($action->result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            </details>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="mt-6">
                {{ $actions->links() }}
            </div>
        @endif
    </div>
</div>