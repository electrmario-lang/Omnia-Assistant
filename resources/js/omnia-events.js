import { escapeHtml, showToast } from './components/toast';
import { showConfirmModal } from './components/modal';

const eventsList = document.getElementById('omnia-events-list');
const reloadButton = document.getElementById('reload-omnia-events-btn');
const clearButton = document.getElementById('clear-omnia-events-btn');

function getCsrfToken() {
    return document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute('content');
}

function getLevelClasses(level) {
    const styles = {
        info: {
            wrapper: 'border-sky-500/30 bg-sky-500/10',
            badge: 'border-sky-500/40 bg-sky-500/10 text-sky-300',
            dot: 'bg-sky-400',
        },
        success: {
            wrapper: 'border-emerald-500/30 bg-emerald-500/10',
            badge: 'border-emerald-500/40 bg-emerald-500/10 text-emerald-300',
            dot: 'bg-emerald-400',
        },
        warning: {
            wrapper: 'border-yellow-500/30 bg-yellow-500/10',
            badge: 'border-yellow-500/40 bg-yellow-500/10 text-yellow-300',
            dot: 'bg-yellow-400',
        },
        error: {
            wrapper: 'border-red-500/30 bg-red-500/10',
            badge: 'border-red-500/40 bg-red-500/10 text-red-300',
            dot: 'bg-red-400',
        },
    };

    return styles[level] ?? styles.info;
}

function renderEvents(events = []) {
    if (!eventsList) {
        return;
    }

    if (!events.length) {
        eventsList.innerHTML = `
            <div class="rounded-xl border border-slate-800 bg-slate-950 p-4 text-sm text-slate-400">
                Nessun evento salvato nella memoria OmnIa.
            </div>
        `;
        return;
    }

    eventsList.innerHTML = events.map((event) => {
        const styles = getLevelClasses(event.level);
        const faceName = event.face_profile?.name ?? null;
        const faceLabel = event.face_profile?.label ?? null;

        return `
            <div class="rounded-xl border ${styles.wrapper} p-4">
                <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-2">
                            <span class="h-2.5 w-2.5 rounded-full ${styles.dot}"></span>

                            <span class="rounded-full border px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide ${styles.badge}">
                                ${escapeHtml(event.level)}
                            </span>

                            <span class="text-xs text-slate-500">
                                ${escapeHtml(event.created_at ?? '')}
                            </span>
                        </div>

                        <p class="mt-3 text-sm font-bold text-slate-100">
                            ${escapeHtml(event.message)}
                        </p>

                        <div class="mt-2 flex flex-wrap gap-2 text-xs text-slate-400">
                            <span class="rounded-lg border border-slate-800 bg-slate-950 px-2 py-1">
                                tipo: ${escapeHtml(event.type)}
                            </span>

                            ${
                                faceName
                                    ? `<span class="rounded-lg border border-slate-800 bg-slate-950 px-2 py-1">
                                        persona: ${escapeHtml(faceName)}${faceLabel ? ` · ${escapeHtml(faceLabel)}` : ''}
                                    </span>`
                                    : ''
                            }
                        </div>
                    </div>
                </div>
            </div>
        `;
    }).join('');
}

async function loadEvents() {
    if (!eventsList) {
        return;
    }

    eventsList.innerHTML = `
        <div class="rounded-xl border border-slate-800 bg-slate-950 p-4 text-sm text-slate-400">
            Caricamento memoria OmnIa...
        </div>
    `;

    try {
        const response = await fetch('/omnia-events', {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
            },
            credentials: 'same-origin',
        });

        if (!response.ok) {
            showToast('Errore nel caricamento della memoria OmnIa.', 'error');
            renderEvents([]);
            return;
        }

        const data = await response.json();

        renderEvents(data.events ?? []);

    } catch (error) {
        console.error(error);
        showToast('Errore nel caricamento degli eventi OmnIa.', 'error');
        renderEvents([]);
    }
}

async function clearEvents() {
    const csrfToken = getCsrfToken();

    if (!csrfToken) {
        showToast('CSRF token non trovato.', 'error');
        return;
    }

    const confirmed = await showConfirmModal({
        title: 'Svuota memoria OmnIa',
        message: 'Vuoi davvero eliminare tutti gli eventi salvati? Questa azione non può essere annullata.',
        confirmText: 'Svuota memoria',
        cancelText: 'Annulla',
        type: 'danger',
    });

    if (!confirmed) {
        showToast('Operazione annullata.', 'info');
        return;
    }

    try {
        const response = await fetch('/omnia-events/clear', {
            method: 'DELETE',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            credentials: 'same-origin',
        });

        const data = await response.json();

        if (!response.ok) {
            showToast(data.message ?? 'Errore durante lo svuotamento della memoria.', 'error');
            return;
        }

        showToast(data.message ?? 'Memoria OmnIa svuotata.', 'success');

        await loadEvents();

    } catch (error) {
        console.error(error);
        showToast('Errore durante lo svuotamento della memoria OmnIa.', 'error');
    }
}

reloadButton?.addEventListener('click', loadEvents);
clearButton?.addEventListener('click', clearEvents);

loadEvents();