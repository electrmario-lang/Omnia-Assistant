<div class="space-y-6">
    <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-cyan-300">
                Memorie OmnIa
            </h1>

            <p class="mt-1 text-sm text-slate-400">
                Qui puoi controllare cosa OmnIa ricorda e correggere le informazioni importanti.
            </p>
        </div>
    </div>

    @if (session('success'))
        <div class="rounded-2xl border border-emerald-500/40 bg-emerald-500/10 p-4 text-sm font-bold text-emerald-300">
            {{ session('success') }}
        </div>
    @endif

    <div class="rounded-2xl border border-cyan-500/20 bg-slate-900/80 p-5 shadow-lg">
        <div class="mb-4 flex items-center justify-between gap-3">
            <h2 class="text-lg font-bold text-slate-100">
                Memorie salvate
            </h2>

            <span class="rounded-full border border-cyan-500/40 bg-cyan-500/10 px-3 py-1 text-xs font-bold text-cyan-300">
                {{ $memories->total() }} totali
            </span>
        </div>

        @if ($memories->isEmpty())
            <div class="rounded-2xl border border-slate-800 bg-slate-950 p-6 text-center text-sm text-slate-400">
                OmnIa non ha ancora memorie salvate.
            </div>
        @else
            <div class="space-y-4">
                @foreach ($memories as $memory)
                    <div class="rounded-2xl border border-slate-800 bg-slate-950 p-4">
                        <form
                            method="POST"
                            action="{{ route('omnia.memories.update', $memory) }}"
                            class="space-y-4"
                        >
                            @csrf
                            @method('PUT')

                            <div class="grid gap-4 md:grid-cols-2">
                                <div>
                                    <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500">
                                        Chiave
                                    </label>

                                    <input
                                        type="text"
                                        name="key"
                                        value="{{ old('key', $memory->key) }}"
                                        class="w-full rounded-2xl border border-cyan-500/60 bg-slate-900 px-4 py-3 text-sm font-semibold text-slate-100 shadow-[0_0_18px_rgba(34,211,238,0.08)] outline-none transition focus:border-cyan-400 focus:ring-2 focus:ring-cyan-500/30"
                                    >
                                </div>

                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500">
                                            Tipo
                                        </label>

                                        @php
                                            $memoryTypes = ['general', 'preference', 'device', 'automation', 'security', 'user', 'system'];
                                            $selectedMemoryType = old('type', $memory->type);
                                        @endphp

                                        <div class="relative" data-custom-select>
                                            <input
                                                type="hidden"
                                                name="type"
                                                value="{{ $selectedMemoryType }}"
                                                data-custom-select-input
                                            >

                                            <button
                                                type="button"
                                                data-custom-select-button
                                                class="flex w-full items-center justify-between rounded-2xl border border-cyan-500/60 bg-slate-900 px-4 py-3 text-left text-sm font-semibold text-slate-100 shadow-[0_0_18px_rgba(34,211,238,0.08)] outline-none transition hover:border-cyan-400 focus:border-cyan-400 focus:ring-2 focus:ring-cyan-500/30"
                                            >
                                                <span data-custom-select-label>
                                                    {{ $selectedMemoryType }}
                                                </span>

                                                <span class="ml-3 text-cyan-300 transition" data-custom-select-arrow>
                                                    ▾
                                                </span>
                                            </button>

                                            <div
                                                data-custom-select-menu
                                                class="absolute left-0 right-0 z-50 mt-2 hidden overflow-hidden rounded-2xl border border-cyan-500/40 bg-slate-950 shadow-2xl shadow-cyan-950/40"
                                            >
                                                @foreach ($memoryTypes as $type)
                                                    <button
                                                        type="button"
                                                        data-custom-select-option
                                                        data-value="{{ $type }}"
                                                        class="flex w-full items-center justify-between px-4 py-3 text-left text-sm font-semibold text-slate-200 transition hover:bg-cyan-500/10 hover:text-cyan-300"
                                                    >
                                                        <span>{{ $type }}</span>

                                                        @if ($selectedMemoryType === $type)
                                                            <span data-custom-select-check class="text-cyan-300">✓</span>
                                                        @endif
                                                    </button>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>

                                    <div>
                                        <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500">
                                            Importanza
                                        </label>

                                        @php
                                            $selectedImportance = (int) old('importance', $memory->importance);
                                        @endphp

                                        <div class="relative" data-custom-select>
                                            <input
                                                type="hidden"
                                                name="importance"
                                                value="{{ $selectedImportance }}"
                                                data-custom-select-input
                                            >

                                            <button
                                                type="button"
                                                data-custom-select-button
                                                class="flex w-full items-center justify-between rounded-2xl border border-cyan-500/60 bg-slate-900 px-4 py-3 text-left text-sm font-semibold text-slate-100 shadow-[0_0_18px_rgba(34,211,238,0.08)] outline-none transition hover:border-cyan-400 focus:border-cyan-400 focus:ring-2 focus:ring-cyan-500/30"
                                            >
                                                <span data-custom-select-label>
                                                    {{ $selectedImportance }}
                                                </span>

                                                <span class="ml-3 text-cyan-300 transition" data-custom-select-arrow>
                                                    ▾
                                                </span>
                                            </button>

                                            <div
                                                data-custom-select-menu
                                                class="absolute left-0 right-0 z-50 mt-2 hidden overflow-hidden rounded-2xl border border-cyan-500/40 bg-slate-950 shadow-2xl shadow-cyan-950/40"
                                            >
                                                @for ($i = 1; $i <= 5; $i++)
                                                    <button
                                                        type="button"
                                                        data-custom-select-option
                                                        data-value="{{ $i }}"
                                                        class="flex w-full items-center justify-between px-4 py-3 text-left text-sm font-semibold text-slate-200 transition hover:bg-cyan-500/10 hover:text-cyan-300"
                                                    >
                                                        <span>{{ $i }}</span>

                                                        @if ($selectedImportance === $i)
                                                            <span data-custom-select-check class="text-cyan-300">✓</span>
                                                        @endif
                                                    </button>
                                                @endfor
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <label class="mb-1 block text-xs font-bold uppercase tracking-wide text-slate-500">
                                    Valore ricordato
                                </label>

                                <textarea
                                    name="value"
                                    rows="3"
                                    class="w-full rounded-2xl border border-cyan-500/60 bg-slate-900 px-4 py-3 text-sm font-semibold text-slate-100 shadow-[0_0_18px_rgba(34,211,238,0.08)] outline-none transition focus:border-cyan-400 focus:ring-2 focus:ring-cyan-500/30"
                                >{{ old('value', $memory->value) }}</textarea>
                            </div>

                            <div class="flex flex-col gap-3 text-xs text-slate-500 md:flex-row md:items-center md:justify-between">
                                <div>
                                    <span>Source: {{ $memory->source ?? 'n/d' }}</span>
                                    <span class="mx-2">•</span>
                                    <span>Aggiornata: {{ $memory->updated_at?->format('d/m/Y H:i') }}</span>
                                </div>

                                <div class="flex gap-3">
                                    <button
                                        type="submit"
                                        class="rounded-2xl border border-cyan-500 bg-cyan-500/10 px-4 py-2 text-sm font-bold text-cyan-300 shadow-[0_0_18px_rgba(34,211,238,0.08)] transition hover:bg-cyan-500/20"
                                    >
                                        Salva
                                    </button>
                                </div>
                            </div>
                        </form>

                        <form
                            method="POST"
                            action="{{ route('omnia.memories.destroy', $memory) }}"
                            class="mt-3"
                            onsubmit="return confirm('Vuoi davvero eliminare questa memoria?')"
                        >
                            @csrf
                            @method('DELETE')

                            <button
                                type="submit"
                                class="rounded-2xl border border-red-500/60 px-4 py-2 text-sm font-bold text-red-300 transition hover:bg-red-500/10"
                            >
                                Elimina memoria
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>

            <div class="mt-6">
                {{ $memories->links() }}
            </div>
        @endif
    </div>
</div>