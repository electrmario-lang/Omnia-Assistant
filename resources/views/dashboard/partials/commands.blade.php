<div class="space-y-6">
    <div class="rounded-2xl border border-cyan-500/30 bg-slate-900/80 p-5 shadow-lg">
        <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
            <div>
                <h3 class="text-lg font-bold text-cyan-300">
                    Cervello Generativo OmnIa
                </h3>

                <p class="mt-1 text-sm text-slate-400">
                    Scrivi un messaggio o un comando. OmnIa userà Gemini per ragionare e rispondere.
                </p>
            </div>

            <span
                id="omnia-ai-status-badge"
                class="rounded-full border border-slate-700 bg-slate-950 px-3 py-1 text-xs font-bold text-slate-300"
            >
                Controllo AI...
            </span>
        </div>

        <div class="mt-5 space-y-4">
            <label for="omnia-ai-message" class="block text-sm font-bold text-slate-300">
                Messaggio per OmnIa
            </label>

            <textarea
                id="omnia-ai-message"
                rows="4"
                class="w-full rounded-2xl border border-slate-700 bg-slate-950 p-4 text-sm text-slate-100 outline-none transition placeholder:text-slate-600 focus:border-cyan-500"
                placeholder="Esempio: OmnIa, analizza lo stato della casa e dimmi cosa controllare..."
            ></textarea>

            <div class="rounded-2xl border border-cyan-500/20 bg-slate-900/80 p-5 shadow-lg">
            <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
                <div>
                    <h3 class="text-lg font-bold text-cyan-300">
                        Comandi rapidi OmnIa
                    </h3>

                    <p class="mt-1 text-sm text-slate-400">
                        Alcuni esempi utili da scrivere nella chat.
                    </p>
                </div>

                <span class="rounded-full border border-cyan-500/40 bg-cyan-500/10 px-3 py-1 text-xs font-bold text-cyan-300">
                    Scrivi: Cosa posso fare?
                </span>
            </div>

            <div class="mt-5 grid gap-4 lg:grid-cols-3">
                <div class="rounded-2xl border border-slate-800 bg-slate-950 p-4">
                    <div class="mb-3 flex items-center gap-2">
                        <span class="text-xl">🗄️</span>
                        <h4 class="font-bold text-slate-100">Memoria</h4>
                    </div>

                    <div class="space-y-2 text-sm text-slate-400">
                        <button type="button" data-command-example="Ricorda che la TV del soggiorno è Samsung" class="block text-left transition hover:text-cyan-300">
                            Ricorda che la TV del soggiorno è Samsung
                        </button>

                        <button type="button" data-command-example="Che TV ho in soggiorno?" class="block text-left transition hover:text-cyan-300">
                            Che TV ho in soggiorno?
                        </button>

                        <button type="button" data-command-example="Dimentica la TV del soggiorno è Samsung" class="block text-left transition hover:text-cyan-300">
                            Dimentica la TV del soggiorno è Samsung
                        </button>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-800 bg-slate-950 p-4">
                    <div class="mb-3 flex items-center gap-2">
                        <span class="text-xl">📡</span>
                        <h4 class="font-bold text-slate-100">Eventi e sistema</h4>
                    </div>

                    <div class="space-y-2 text-sm text-slate-400">
                        <button type="button" data-command-example="Cosa è successo oggi?" class="block text-left transition hover:text-cyan-300">
                            Cosa è successo oggi?
                        </button>

                        <button type="button" data-command-example="Ci sono stati errori?" class="block text-left transition hover:text-cyan-300">
                            Ci sono stati errori?
                        </button>

                        <button type="button" data-command-example="Analizza lo stato attuale del sistema" class="block text-left transition hover:text-cyan-300">
                            Analizza lo stato attuale del sistema
                        </button>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-800 bg-slate-950 p-4">
                    <div class="mb-3 flex items-center gap-2">
                        <span class="text-xl">⚡</span>
                        <h4 class="font-bold text-slate-100">Azioni</h4>
                    </div>

                    <div class="space-y-2 text-sm text-slate-400">
                        <button type="button" data-command-example="Prepara azione per controllare lo stato sistema" class="block text-left transition hover:text-cyan-300">
                            Prepara azione per controllare lo stato sistema
                        </button>

                        <button type="button" data-command-example="Prepara azione per controllare dispositivi" class="block text-left transition hover:text-cyan-300">
                            Prepara azione per controllare dispositivi
                        </button>

                        <button type="button" data-command-example="Prepara azione per controllare eventi recenti" class="block text-left transition hover:text-cyan-300">
                            Prepara azione per controllare eventi recenti
                        </button>

                        <button type="button" data-command-example="Prepara azione per accendere la TV" class="block text-left transition hover:text-cyan-300">
                            Prepara azione per accendere la TV
                        </button>

                        <button type="button" data-command-example="Prepara azione per spegnere la TV" class="block text-left transition hover:text-cyan-300">
                            Prepara azione per spegnere la TV
                        </button>

                        <button type="button" data-command-example="Prepara azione per aprire Netflix sulla TV" class="block text-left transition hover:text-cyan-300">
                            Prepara azione per aprire Netflix sulla TV
                        </button>

                        <button type="button" data-command-example="Prepara azione per andare al canale 5 sulla TV" class="block text-left transition hover:text-cyan-300">
                            Prepara azione per andare al canale 5 sulla TV
                        </button>
                    </div>
                </div>
            </div>
        </div>

            <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                <p id="omnia-ai-status" class="text-sm text-slate-500">
                    In attesa di un comando.
                </p>

                <button
                    type="button"
                    id="omnia-ai-send-btn"
                    class="rounded-xl border border-cyan-500 bg-cyan-500/10 px-5 py-3 text-sm font-bold text-cyan-300 transition hover:bg-cyan-500/20 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    Chiedi a OmnIa
                </button>
            </div>
        </div>
    </div>

    <div
        id="omnia-ai-response-card"
        class="hidden rounded-2xl border border-slate-700 bg-slate-900 p-5 shadow-lg"
    >
        <div class="mb-3 flex items-center justify-between gap-3">
            <h3 class="text-sm font-bold uppercase tracking-wide text-cyan-300">
                Risposta OmnIa
            </h3>

            <span id="omnia-ai-provider" class="rounded-full border border-slate-700 px-3 py-1 text-xs text-slate-400">
                Gemini
            </span>
        </div>

        <div
            id="omnia-ai-response"
            class="whitespace-pre-line rounded-xl border border-slate-800 bg-slate-950 p-4 text-sm leading-6 text-slate-200"
        ></div>
    </div>
</div>