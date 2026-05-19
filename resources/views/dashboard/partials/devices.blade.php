<div class="rounded-2xl border border-slate-800 bg-slate-950/60 p-6">
    <div>
        <div class="mb-6 flex items-center justify-between">
            <div>
                <h3 class="text-xl font-bold text-cyan-300">
                    Dispositivi
                </h3>

                <p class="mt-1 text-sm text-slate-400">
                    Lista dei dispositivi registrati nel sistema OmnIa.
                </p>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row">
                <a href="{{ route('devices.inactive') }}"
                class="rounded-xl border border-cyan-500 px-4 py-2 text-sm font-bold text-cyan-300 transition hover:bg-slate-800">
                    Disattivati
                </a>

                <a href="{{ route('devices.create') }}"
                class="rounded-xl border border-cyan-500 px-4 py-2 text-sm font-bold text-cyan-300 transition hover:bg-slate-800">
                    + Aggiungi dispositivo
                </a>
            </div>
        </div>
        @if (session('success'))
            <div class="mb-6 rounded-xl border border-green-500/40 bg-green-500/10 p-4 text-sm font-bold text-green-300">
                {{ session('success') }}
            </div>
        @endif
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @forelse ($devices as $device)
                <div class="rounded-2xl border border-slate-800 bg-slate-900 p-4 shadow-md">
                    <div class="flex items-center justify-between gap-3">
                        <h4 class="font-bold text-slate-100">
                            {{ $device->name }}
                        </h4>

                        <span class="rounded-full px-3 py-1 text-xs font-bold
                            {{ $device->status === 'online'
                                ? 'border border-green-500/40 bg-green-500/10 text-green-300'
                                : 'border border-red-500/40 bg-red-500/10 text-red-300'
                            }}">
                            {{ $device->status }}
                        </span>
                    </div>

                    <div class="mt-4 space-y-2 text-sm text-slate-400">
                        <p>
                            Tipo:
                            <span class="text-slate-200">
                                {{ $device->type }}
                            </span>
                        </p>

                        <p>
                            Identificativo:
                            <span class="text-slate-200">
                                {{ $device->identifier }}
                            </span>
                        </p>

                        <p>
                            Ultimo segnale:
                            <span class="text-slate-200">
                                {{ $device->last_seen_at?->format('d/m/Y H:i') ?? 'Mai' }}
                            </span>
                        </p>
                            <div class="mt-5 flex justify-end gap-3">
                                <a href="{{ route('devices.edit', $device) }}"
                                class="rounded-xl border border-cyan-500 px-4 py-2 text-xs font-bold text-cyan-300 transition hover:bg-slate-800">
                                    Modifica
                                </a>

                                <form method="POST" action="{{ route('devices.deactivate', $device) }}">
                                    @csrf
                                    @method('PATCH')

                                    <button
                                        type="submit"
                                        onclick="return confirm('Vuoi davvero disattivare questo dispositivo?')"
                                        class="rounded-xl border border-red-500 px-4 py-2 text-xs font-bold text-red-300 transition hover:bg-red-500/10"
                                    >
                                        Disattiva
                                    </button>
                                </form>
                            </div>
                    </div>
                </div>
            @empty
                <div class="rounded-2xl border border-slate-800 bg-slate-900 p-6 text-slate-400">
                    Nessun dispositivo registrato.
                </div>
            @endforelse
        </div>
    </div>
</div>