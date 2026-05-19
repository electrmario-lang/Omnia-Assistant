<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-cyan-300">
                Eventi OmnIa
            </h1>

            <p class="mt-1 text-sm text-slate-400">
                Timeline operativa degli eventi registrati da OmnIa.
            </p>
        </div>
    </div>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-5">
        <div class="rounded-2xl border border-cyan-500/20 bg-slate-900/80 p-4 shadow-lg">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500">
                        Eventi totali
                    </p>

                    <p class="mt-2 text-2xl font-black text-cyan-300">
                        {{ $eventStats['total'] ?? 0 }}
                    </p>
                </div>

                <div class="flex h-11 w-11 items-center justify-center rounded-2xl border border-cyan-500/30 bg-cyan-500/10 text-xl">
                    📡
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-red-500/20 bg-slate-900/80 p-4 shadow-lg">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500">
                        Errori
                    </p>

                    <p class="mt-2 text-2xl font-black text-red-300">
                        {{ $eventStats['errors'] ?? 0 }}
                    </p>
                </div>

                <div class="flex h-11 w-11 items-center justify-center rounded-2xl border border-red-500/30 bg-red-500/10 text-xl">
                    ⚠️
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-yellow-500/20 bg-slate-900/80 p-4 shadow-lg">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500">
                        Warning
                    </p>

                    <p class="mt-2 text-2xl font-black text-yellow-300">
                        {{ $eventStats['warnings'] ?? 0 }}
                    </p>
                </div>

                <div class="flex h-11 w-11 items-center justify-center rounded-2xl border border-yellow-500/30 bg-yellow-500/10 text-xl">
                    🔶
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-emerald-500/20 bg-slate-900/80 p-4 shadow-lg">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500">
                        Memorie create
                    </p>

                    <p class="mt-2 text-2xl font-black text-emerald-300">
                        {{ $eventStats['memories_created'] ?? 0 }}
                    </p>
                </div>

                <div class="flex h-11 w-11 items-center justify-center rounded-2xl border border-emerald-500/30 bg-emerald-500/10 text-xl">
                    🗄️
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-700 bg-slate-900/80 p-4 shadow-lg">
            <div class="flex h-full flex-col justify-between gap-3">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500">
                        Ultimo evento
                    </p>

                    <div class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-700 bg-slate-950 text-lg">
                        🕒
                    </div>
                </div>

                @if (! empty($eventStats['last_event']))
                    <div>
                        <p class="truncate text-sm font-bold text-slate-200">
                            {{ $eventStats['last_event']->type }}
                        </p>

                        <p class="mt-1 text-xs text-slate-500">
                            {{ $eventStats['last_event']->created_at?->format('d/m/Y H:i') }}
                        </p>
                    </div>
                @else
                    <p class="text-sm text-slate-500">
                        Nessun evento.
                    </p>
                @endif
            </div>
        </div>
    </div>

    <div class="rounded-2xl border border-cyan-500/20 bg-slate-900/80 p-5 shadow-lg">
        <form method="GET" action="{{ route('omnia.events.index') }}" class="grid gap-4 md:grid-cols-4">
            <div>
                <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500">
                    Cerca
                </label>

                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    placeholder="Messaggio, type, level..."
                    class="w-full rounded-2xl border border-cyan-500/60 bg-slate-950 px-4 py-3 text-sm font-semibold text-slate-100 shadow-[0_0_18px_rgba(34,211,238,0.08)] outline-none transition placeholder:text-slate-600 focus:border-cyan-400 focus:ring-2 focus:ring-cyan-500/30"
                >
            </div>

            <div>
                <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500">
                    Tipo evento
                </label>

                <div class="relative" data-custom-select>
                    <input
                        type="hidden"
                        name="type"
                        value="{{ $selectedType }}"
                        data-custom-select-input
                    >

                    <button
                        type="button"
                        data-custom-select-button
                        class="flex w-full items-center justify-between rounded-2xl border border-cyan-500/60 bg-slate-950 px-4 py-3 text-left text-sm font-semibold text-slate-100 shadow-[0_0_18px_rgba(34,211,238,0.08)] outline-none transition hover:border-cyan-400 focus:border-cyan-400 focus:ring-2 focus:ring-cyan-500/30"
                    >
                        <span data-custom-select-label>
                            {{ $selectedType ?: 'Tutti' }}
                        </span>

                        <span class="ml-3 text-cyan-300 transition" data-custom-select-arrow>
                            ▾
                        </span>
                    </button>

                    <div
                        data-custom-select-menu
                        class="absolute left-0 right-0 z-50 mt-2 hidden overflow-hidden rounded-2xl border border-cyan-500/40 bg-slate-950 shadow-2xl shadow-cyan-950/40"
                    >
                        <button
                            type="button"
                            data-custom-select-option
                            data-value=""
                            class="flex w-full items-center justify-between px-4 py-3 text-left text-sm font-semibold text-slate-200 transition hover:bg-cyan-500/10 hover:text-cyan-300"
                        >
                            <span>Tutti</span>

                            @if ($selectedType === '')
                                <span class="text-cyan-300">✓</span>
                            @endif
                        </button>

                        @foreach ($types as $type)
                            <button
                                type="button"
                                data-custom-select-option
                                data-value="{{ $type }}"
                                class="flex w-full items-center justify-between px-4 py-3 text-left text-sm font-semibold text-slate-200 transition hover:bg-cyan-500/10 hover:text-cyan-300"
                            >
                                <span>{{ $type }}</span>

                                @if ($selectedType === $type)
                                    <span class="text-cyan-300">✓</span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <div>
                <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500">
                    Livello
                </label>

                <div class="relative" data-custom-select>
                    <input
                        type="hidden"
                        name="level"
                        value="{{ $selectedLevel }}"
                        data-custom-select-input
                    >

                    <button
                        type="button"
                        data-custom-select-button
                        class="flex w-full items-center justify-between rounded-2xl border border-cyan-500/60 bg-slate-950 px-4 py-3 text-left text-sm font-semibold text-slate-100 shadow-[0_0_18px_rgba(34,211,238,0.08)] outline-none transition hover:border-cyan-400 focus:border-cyan-400 focus:ring-2 focus:ring-cyan-500/30"
                    >
                        <span data-custom-select-label>
                            {{ $selectedLevel ?: 'Tutti' }}
                        </span>

                        <span class="ml-3 text-cyan-300 transition" data-custom-select-arrow>
                            ▾
                        </span>
                    </button>

                    <div
                        data-custom-select-menu
                        class="absolute left-0 right-0 z-50 mt-2 hidden overflow-hidden rounded-2xl border border-cyan-500/40 bg-slate-950 shadow-2xl shadow-cyan-950/40"
                    >
                        <button
                            type="button"
                            data-custom-select-option
                            data-value=""
                            class="flex w-full items-center justify-between px-4 py-3 text-left text-sm font-semibold text-slate-200 transition hover:bg-cyan-500/10 hover:text-cyan-300"
                        >
                            <span>Tutti</span>

                            @if ($selectedLevel === '')
                                <span class="text-cyan-300">✓</span>
                            @endif
                        </button>

                        @foreach ($levels as $level)
                            <button
                                type="button"
                                data-custom-select-option
                                data-value="{{ $level }}"
                                class="flex w-full items-center justify-between px-4 py-3 text-left text-sm font-semibold text-slate-200 transition hover:bg-cyan-500/10 hover:text-cyan-300"
                            >
                                <span>{{ $level }}</span>

                                @if ($selectedLevel === $level)
                                    <span class="text-cyan-300">✓</span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="flex items-end gap-3">
                <button
                    type="submit"
                    class="w-full rounded-2xl border border-cyan-500 bg-cyan-500/10 px-4 py-3 text-sm font-bold text-cyan-300 shadow-[0_0_18px_rgba(34,211,238,0.08)] transition hover:bg-cyan-500/20"
                >
                    Filtra
                </button>

                <a
                    href="{{ route('omnia.events.index') }}"
                    class="rounded-2xl border border-slate-700 px-4 py-3 text-sm font-bold text-slate-300 transition hover:bg-slate-800"
                >
                    Reset
                </a>
            </div>
        </form>
    </div>

    <div class="rounded-2xl border border-cyan-500/20 bg-slate-900/80 p-5 shadow-lg">
        <div class="mb-4 flex items-center justify-between gap-3">
            <h2 class="text-lg font-bold text-slate-100">
                Timeline
            </h2>

            <span class="rounded-full border border-cyan-500/40 bg-cyan-500/10 px-3 py-1 text-xs font-bold text-cyan-300">
                {{ $events->total() }} eventi
            </span>
        </div>

        @if ($events->isEmpty())
            <div class="rounded-2xl border border-slate-800 bg-slate-950 p-6 text-center text-sm text-slate-400">
                Nessun evento trovato.
            </div>
        @else
            <div class="space-y-4">
                @foreach ($events as $event)
                    @php
                        $levelClasses = [
                            'success' => 'border-emerald-500/40 bg-emerald-500/10 text-emerald-300',
                            'info' => 'border-cyan-500/40 bg-cyan-500/10 text-cyan-300',
                            'warning' => 'border-yellow-500/40 bg-yellow-500/10 text-yellow-300',
                            'error' => 'border-red-500/40 bg-red-500/10 text-red-300',
                        ];

                        $levelClass = $levelClasses[$event->level] ?? 'border-slate-500/40 bg-slate-500/10 text-slate-300';
                    @endphp

                    <div class="rounded-2xl border border-slate-800 bg-slate-950 p-4">
                        <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
                            <div class="space-y-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-full border border-slate-700 px-3 py-1 text-xs font-bold text-slate-300">
                                        {{ $event->type }}
                                    </span>

                                    <span class="rounded-full border px-3 py-1 text-xs font-bold {{ $levelClass }}">
                                        {{ $event->level }}
                                    </span>

                                    <span class="text-xs text-slate-500">
                                        {{ $event->created_at?->format('d/m/Y H:i:s') }}
                                    </span>
                                </div>

                                <p class="text-sm leading-6 text-slate-200">
                                    {{ $event->message }}
                                </p>
                            </div>

                            @if ($event->user_id)
                                <span class="rounded-full border border-slate-700 px-3 py-1 text-xs text-slate-400">
                                    User #{{ $event->user_id }}
                                </span>
                            @endif
                        </div>

                        @if (! empty($event->metadata))
                            <details class="mt-4 rounded-xl border border-slate-800 bg-slate-900">
                                <summary class="cursor-pointer px-4 py-3 text-xs font-bold uppercase tracking-wide text-slate-400">
                                    Metadata
                                </summary>

                                <pre class="overflow-auto border-t border-slate-800 p-4 text-xs leading-5 text-slate-300">{{ json_encode($event->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            </details>
                        @endif
                    </div>
                @endforeach
            </div>

            <div class="mt-6">
                {{ $events->links() }}
            </div>
        @endif
    </div>
</div>