<div>
    <div class="mb-6">
        <h3 class="text-xl font-bold text-cyan-300">
            Impostazioni
        </h3>

        <p class="mt-1 text-sm text-slate-400">
            Configurazioni principali del sistema OmnIa.
        </p>
    </div>

    @if (session('success'))
        <div class="mb-6 rounded-xl border border-green-500/40 bg-green-500/10 p-4 text-sm font-bold text-green-300">
            {{ session('success') }}
        </div>
    @endif

    {{-- SICUREZZA ACCOUNT --}}
    <div class="mb-6 space-y-6">
        {{-- PASSKEY --}}
        <section class="rounded-2xl border border-slate-700 bg-slate-900 p-6 text-white">
            <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                <div>
                    <h2 class="text-lg font-bold">
                        Passkey
                    </h2>

                    <p class="mt-1 text-sm text-slate-400">
                        Gestisci le passkey salvate sui tuoi dispositivi.
                    </p>
                </div>

                <button
                    type="button"
                    id="show-passkeys-btn"
                    class="rounded-xl border border-slate-600 px-4 py-2 text-sm font-bold text-slate-200 transition hover:bg-slate-800"
                >
                    Mostra passkey
                </button>
            </div>

            <div class="mt-5 flex flex-col gap-3 sm:flex-row">
                <button
                    type="button"
                    id="register-passkey-btn"
                    class="rounded-xl border border-cyan-500 px-5 py-3 text-sm font-bold text-cyan-300 transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    Registra nuova passkey
                </button>
            </div>

            <div
                id="passkeys-list"
                class="mt-5 hidden space-y-3"
            ></div>
        </section>

        {{-- CAMBIA PASSWORD --}}
        <section class="rounded-2xl border border-slate-700 bg-slate-900 p-6 text-white">
            <div>
                <h2 class="text-lg font-bold">
                    Cambia password
                </h2>

                <p class="mt-1 text-sm text-slate-400">
                    Aggiorna la password del tuo account. Ti consigliamo di usare una password lunga e unica.
                </p>
            </div>

            <form id="change-password-form" class="mt-5 grid gap-4">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="mb-2 block text-sm font-bold text-slate-300">
                        Password attuale
                    </label>

                    <input
                        type="password"
                        id="current_password"
                        name="current_password"
                        autocomplete="current-password"
                        class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-sm text-white outline-none transition placeholder:text-slate-500 focus:border-cyan-400"
                        placeholder="Inserisci la password attuale"
                    >

                    <p data-error-for="current_password" class="mt-2 hidden text-xs font-semibold text-red-300"></p>
                </div>

                <div>
                    <label for="password" class="mb-2 block text-sm font-bold text-slate-300">
                        Nuova password
                    </label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        autocomplete="new-password"
                        class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-sm text-white outline-none transition placeholder:text-slate-500 focus:border-cyan-400"
                        placeholder="Minimo 8 caratteri"
                    >

                    <p data-error-for="password" class="mt-2 hidden text-xs font-semibold text-red-300"></p>
                </div>

                <div>
                    <label for="password_confirmation" class="mb-2 block text-sm font-bold text-slate-300">
                        Conferma nuova password
                    </label>

                    <input
                        type="password"
                        id="password_confirmation"
                        name="password_confirmation"
                        autocomplete="new-password"
                        class="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 text-sm text-white outline-none transition placeholder:text-slate-500 focus:border-cyan-400"
                        placeholder="Ripeti la nuova password"
                    >

                    <p data-error-for="password_confirmation" class="mt-2 hidden text-xs font-semibold text-red-300"></p>
                </div>

                <div class="flex justify-end">
                    <button
                        type="submit"
                        id="change-password-btn"
                        class="rounded-xl bg-cyan-500 px-5 py-3 text-sm font-bold text-slate-950 transition hover:bg-cyan-400 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        Aggiorna password
                    </button>
                </div>
            </form>
        </section>

        {{-- RICONOSCIMENTO FACCIALE --}}
        <section class="rounded-2xl border border-slate-700 bg-slate-900 p-6 text-white">
            <div class="flex flex-col gap-4 xl:flex-row xl:items-start xl:justify-between">
                <div>
                    <h2 class="text-lg font-bold">
                        Riconoscimento facciale sperimentale
                    </h2>

                    <p class="mt-1 text-sm text-slate-400">
                        Test webcam per rilevare presenza e identità tramite face recognition locale nel browser.
                    </p>
                </div>

                <div class="flex flex-wrap gap-3">
                    <button
                        type="button"
                        id="start-face-check-btn"
                        class="rounded-xl border border-cyan-500 px-5 py-3 text-sm font-bold text-cyan-300 transition hover:bg-slate-800"
                    >
                        Avvia webcam
                    </button>

                    <button
                        type="button"
                        id="stop-face-check-btn"
                        class="hidden rounded-xl border border-red-500 px-5 py-3 text-sm font-bold text-red-300 transition hover:bg-red-950"
                    >
                        Ferma webcam
                    </button>

                    <button
                        type="button"
                        id="enroll-face-btn"
                        class="rounded-xl border border-emerald-500 px-5 py-3 text-sm font-bold text-emerald-300 transition hover:bg-emerald-950 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        Registra volto
                    </button>
                </div>
            </div>

            <div class="mt-6 grid gap-5 xl:grid-cols-[minmax(0,1.35fr)_minmax(320px,0.65fr)]">
                <div class="relative aspect-video overflow-hidden rounded-2xl border border-slate-800 bg-black">
                    <video
                        id="face-check-video"
                        class="h-full w-full object-contain"
                        autoplay
                        muted
                        playsinline
                    ></video>

                    <canvas
                        id="face-check-canvas"
                        class="pointer-events-none absolute inset-0 h-full w-full"
                    ></canvas>
                </div>

                <div class="space-y-4">
                    <p id="face-check-status"></p>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="rounded-xl border border-slate-800 bg-slate-950 p-4">
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">
                                Presenza
                            </p>

                            <p id="face-presence-status" class="mt-2 text-sm font-bold text-slate-300">
                                Non confermata
                            </p>
                        </div>

                        <div class="rounded-xl border border-slate-800 bg-slate-950 p-4">
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">
                                Tempo rilevamento
                            </p>

                            <p id="face-detection-timer" class="mt-2 text-sm font-bold text-slate-300">
                                0.0s
                            </p>
                        </div>

                        <div class="rounded-xl border border-slate-800 bg-slate-950 p-4 sm:col-span-2">
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">
                                Identità rilevata
                            </p>

                            <p id="face-identity-status" class="mt-2 text-sm font-bold text-slate-300">
                                Non verificata
                            </p>

                            <p id="face-identity-distance" class="mt-1 text-xs text-slate-500">
                                Distanza: -
                            </p>
                        </div>

                        <div class="rounded-xl border border-slate-800 bg-slate-950 p-4 sm:col-span-2">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wide text-slate-500">
                                    Volti salvati
                                </p>

                                <p id="face-profiles-count" class="mt-1 text-xs text-slate-500">
                                    Nessun volto caricato
                                </p>
                            </div>

                            <button
                                type="button"
                                id="reload-face-profiles-btn"
                                class="rounded-lg border border-slate-700 px-3 py-2 text-xs font-bold text-slate-300 transition hover:bg-slate-900"
                            >
                                Aggiorna
                            </button>
                        </div>

                        <div
                            id="face-profiles-list"
                            class="mt-4 max-h-44 space-y-2 overflow-y-auto pr-1"
                        ></div>
                    </div>
                    </div>


                    <div class="rounded-xl border border-slate-800 bg-slate-950 p-4 sm:col-span-2">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wide text-slate-500">
                                Eventi OmnIa
                            </p>

                            <p id="omnia-face-message" class="mt-2 text-sm font-bold text-cyan-300">
                                In attesa di riconoscimento...
                            </p>
                        </div>

                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-cyan-500/40 bg-cyan-500/10 text-lg">
                            🧠
                        </div>
                    </div>

                    <div
                        id="omnia-face-events"
                        class="mt-4 max-h-44 space-y-2 overflow-y-auto pr-1 text-xs text-slate-400"
                    ></div>
                </div>

                    <div class="rounded-xl border border-slate-800 bg-slate-950 p-4 text-sm text-slate-400">
                        <p class="font-bold text-slate-200">
                            Roadmap
                        </p>

                        <ul class="mt-3 list-disc space-y-2 pl-5">
                            <li>Rilevamento volto</li>
                            <li>Riconoscimento Mario</li>
                            <li>Riconoscimento voce</li>
                            <li>Comandi personalizzati OmnIa</li>
                        </ul>
                    </div>
                </div>
            </div>
        </section>
        {{-- MEMORIA OMNIA --}}
        <section class="rounded-2xl border border-slate-700 bg-slate-900 p-6 text-white">
            <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                <div>
                    <h2 class="text-lg font-bold">
                        Memoria OmnIa
                    </h2>

                    <p class="mt-1 text-sm text-slate-400">
                        Ultimi eventi salvati da OmnIa durante il riconoscimento e il monitoraggio.
                    </p>
                </div>

                <div class="flex flex-wrap gap-3">
                    <button
                        type="button"
                        id="reload-omnia-events-btn"
                        class="rounded-xl border border-cyan-500 px-5 py-3 text-sm font-bold text-cyan-300 transition hover:bg-slate-800"
                    >
                        Aggiorna
                    </button>

                    <button
                        type="button"
                        id="clear-omnia-events-btn"
                        class="rounded-xl border border-red-500 px-5 py-3 text-sm font-bold text-red-300 transition hover:bg-red-950"
                    >
                        Svuota memoria
                    </button>
                </div>
            </div>

            <div class="mt-5">
                <div
                    id="omnia-events-list"
                    class="space-y-3"
                >
                    <div class="rounded-xl border border-slate-800 bg-slate-950 p-4 text-sm text-slate-400">
                        Caricamento memoria OmnIa...
                    </div>
                </div>
            </div>
        </section>
    </div>

    {{-- IMPOSTAZIONI SISTEMA --}}
    <form method="POST" action="{{ route('settings.update') }}">
        @csrf
        @method('PUT')

        @forelse ($settings as $group => $items)
            <div class="mb-6 rounded-2xl border border-slate-800 bg-slate-900 p-5">
                <h4 class="mb-4 text-lg font-bold capitalize text-cyan-300">
                    {{ $group }}
                </h4>

                <div class="space-y-4">
                    @foreach ($items as $setting)
                        <div class="rounded-xl border border-slate-800 bg-slate-950 p-4">
                            <div class="grid gap-4 md:grid-cols-2 md:items-center">
                                <div>
                                    <p class="font-bold text-slate-100">
                                        {{ $setting->label }}
                                    </p>

                                    @if ($setting->description)
                                        <p class="mt-1 text-sm text-slate-400">
                                            {{ $setting->description }}
                                        </p>
                                    @endif

                                    <p class="mt-2 text-xs text-slate-500">
                                        key: {{ $setting->key }} | type: {{ $setting->type }}
                                    </p>
                                </div>

                                <div>
                                    @if (! $setting->editable)
                                        <div class="rounded-xl border border-slate-700 px-4 py-3 text-sm font-bold text-slate-400">
                                            {{ $setting->value }}
                                        </div>
                                    @elseif ($setting->type === 'boolean')
                                        <label class="flex items-center justify-between gap-4 rounded-xl border border-slate-700 bg-slate-900 px-4 py-3">
                                            <span class="text-sm font-bold text-slate-300">
                                                {{ $setting->typed_value ? 'Attivo' : 'Disattivo' }}
                                            </span>

                                            <input
                                                type="checkbox"
                                                name="settings[{{ $setting->key }}]"
                                                value="1"
                                                @checked($setting->typed_value)
                                                class="h-5 w-5 rounded border-slate-700 bg-slate-950"
                                            >
                                        </label>
                                    @elseif ($setting->type === 'integer')
                                        <input
                                            type="number"
                                            name="settings[{{ $setting->key }}]"
                                            value="{{ $setting->value }}"
                                            min="0"
                                            class="w-full rounded-xl border border-slate-700 bg-slate-900 px-4 py-3 text-slate-100 outline-none transition focus:border-cyan-500"
                                        >
                                    @elseif ($setting->type === 'float')
                                        <input
                                            type="number"
                                            step="0.01"
                                            name="settings[{{ $setting->key }}]"
                                            value="{{ $setting->value }}"
                                            class="w-full rounded-xl border border-slate-700 bg-slate-900 px-4 py-3 text-slate-100 outline-none transition focus:border-cyan-500"
                                        >
                                    @else
                                        <input
                                            type="text"
                                            name="settings[{{ $setting->key }}]"
                                            value="{{ $setting->value }}"
                                            class="w-full rounded-xl border border-slate-700 bg-slate-900 px-4 py-3 text-slate-100 outline-none transition focus:border-cyan-500"
                                        >
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="rounded-2xl border border-slate-800 bg-slate-900 p-6 text-slate-400">
                Nessuna impostazione configurata.
            </div>
        @endforelse

        <div class="sticky bottom-0 mt-6 rounded-2xl border border-slate-800 bg-slate-950/95 p-4 backdrop-blur">
            <div class="flex justify-end">
                <button
                    type="submit"
                    class="rounded-xl border border-cyan-500 px-5 py-3 text-sm font-bold text-cyan-300 transition hover:bg-slate-800"
                >
                    Salva impostazioni
                </button>
            </div>
        </div>
    </form>
</div>