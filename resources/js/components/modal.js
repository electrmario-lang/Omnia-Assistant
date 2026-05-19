import { escapeHtml } from './toast';

export function showConfirmModal({
    title = 'Conferma azione',
    message = 'Vuoi continuare?',
    confirmText = 'Conferma',
    cancelText = 'Annulla',
    type = 'danger',
} = {}) {
    return new Promise((resolve) => {
        const colors = {
            danger: {
                panel: 'border-red-500/40',
                icon: 'bg-red-500/15 text-red-300',
                button: 'bg-red-500 text-white hover:bg-red-400',
                iconText: '!',
            },
            warning: {
                panel: 'border-yellow-500/40',
                icon: 'bg-yellow-500/15 text-yellow-300',
                button: 'bg-yellow-500 text-slate-950 hover:bg-yellow-400',
                iconText: '!',
            },
            info: {
                panel: 'border-sky-500/40',
                icon: 'bg-sky-500/15 text-sky-300',
                button: 'bg-sky-500 text-slate-950 hover:bg-sky-400',
                iconText: 'i',
            },
        };

        const selected = colors[type] ?? colors.info;

        const overlay = document.createElement('div');

        overlay.className = `
            fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4
            opacity-0 backdrop-blur-sm transition duration-200
        `;

        overlay.innerHTML = `
            <div class="w-full max-w-md scale-95 rounded-2xl border ${selected.panel} bg-slate-950 p-6 text-white shadow-2xl transition duration-200">
                <div class="flex items-start gap-4">
                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl ${selected.icon}">
                        <span class="text-xl font-black">${escapeHtml(selected.iconText)}</span>
                    </div>

                    <div class="min-w-0 flex-1">
                        <h3 class="text-lg font-bold">
                            ${escapeHtml(title)}
                        </h3>

                        <p class="mt-2 text-sm leading-6 text-slate-400">
                            ${escapeHtml(message)}
                        </p>
                    </div>
                </div>

                <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <button
                        type="button"
                        data-modal-cancel
                        class="rounded-xl border border-slate-700 px-4 py-2 text-sm font-bold text-slate-300 transition hover:bg-slate-900"
                    >
                        ${escapeHtml(cancelText)}
                    </button>

                    <button
                        type="button"
                        data-modal-confirm
                        class="rounded-xl px-4 py-2 text-sm font-bold transition ${selected.button}"
                    >
                        ${escapeHtml(confirmText)}
                    </button>
                </div>
            </div>
        `;

        document.body.appendChild(overlay);

        const panel = overlay.firstElementChild;

        const close = (result) => {
            overlay.classList.add('opacity-0');
            panel.classList.add('scale-95');
            panel.classList.remove('scale-100');

            setTimeout(() => {
                overlay.remove();
                resolve(result);
            }, 200);
        };

        requestAnimationFrame(() => {
            overlay.classList.remove('opacity-0');
            panel.classList.remove('scale-95');
            panel.classList.add('scale-100');
        });

        overlay.querySelector('[data-modal-cancel]')?.addEventListener('click', () => {
            close(false);
        });

        overlay.querySelector('[data-modal-confirm]')?.addEventListener('click', () => {
            close(true);
        });

        overlay.addEventListener('click', (event) => {
            if (event.target === overlay) {
                close(false);
            }
        });

        const handleEscape = (event) => {
            if (event.key === 'Escape') {
                document.removeEventListener('keydown', handleEscape);
                close(false);
            }
        };

        document.addEventListener('keydown', handleEscape);
    });
}

export function showInputModal({
    title = 'Inserisci valore',
    message = '',
    label = 'Valore',
    defaultValue = '',
    placeholder = '',
    confirmText = 'Salva',
    cancelText = 'Annulla',
} = {}) {
    return new Promise((resolve) => {
        const overlay = document.createElement('div');

        overlay.className = `
            fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4
            opacity-0 backdrop-blur-sm transition duration-200
        `;

        overlay.innerHTML = `
            <div class="w-full max-w-md scale-95 rounded-2xl border border-sky-500/40 bg-slate-950 p-6 text-white shadow-2xl transition duration-200">
                <div>
                    <div class="flex items-start gap-4">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-sky-500/15 text-sky-300">
                            <span class="text-xl font-black">✎</span>
                        </div>

                        <div class="min-w-0 flex-1">
                            <h3 class="text-lg font-bold">
                                ${escapeHtml(title)}
                            </h3>

                            ${
                                message
                                    ? `<p class="mt-2 text-sm leading-6 text-slate-400">${escapeHtml(message)}</p>`
                                    : ''
                            }
                        </div>
                    </div>

                    <label class="mt-5 block text-sm font-bold text-slate-300">
                        ${escapeHtml(label)}
                    </label>

                    <input
                        type="text"
                        data-modal-input
                        value="${escapeHtml(defaultValue)}"
                        placeholder="${escapeHtml(placeholder)}"
                        class="mt-2 w-full rounded-xl border border-slate-700 bg-slate-900 px-4 py-3 text-sm text-white outline-none transition placeholder:text-slate-500 focus:border-sky-400"
                    >

                    <p data-modal-error class="mt-2 hidden text-xs font-semibold text-red-300">
                        Inserisci un nome valido.
                    </p>
                </div>

                <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <button
                        type="button"
                        data-modal-cancel
                        class="rounded-xl border border-slate-700 px-4 py-2 text-sm font-bold text-slate-300 transition hover:bg-slate-900"
                    >
                        ${escapeHtml(cancelText)}
                    </button>

                    <button
                        type="button"
                        data-modal-confirm
                        class="rounded-xl bg-sky-500 px-4 py-2 text-sm font-bold text-slate-950 transition hover:bg-sky-400"
                    >
                        ${escapeHtml(confirmText)}
                    </button>
                </div>
            </div>
        `;

        document.body.appendChild(overlay);

        const panel = overlay.firstElementChild;
        const input = overlay.querySelector('[data-modal-input]');
        const error = overlay.querySelector('[data-modal-error]');

        const close = (result) => {
            overlay.classList.add('opacity-0');
            panel.classList.add('scale-95');
            panel.classList.remove('scale-100');

            setTimeout(() => {
                overlay.remove();
                resolve(result);
            }, 200);
        };

        const submit = () => {
            const value = input.value.trim();

            if (!value) {
                error.classList.remove('hidden');
                input.classList.add('border-red-400');
                input.focus();
                return;
            }

            close(value);
        };

        requestAnimationFrame(() => {
            overlay.classList.remove('opacity-0');
            panel.classList.remove('scale-95');
            panel.classList.add('scale-100');

            input.focus();
            input.select();
        });

        overlay.querySelector('[data-modal-cancel]')?.addEventListener('click', () => {
            close(null);
        });

        overlay.querySelector('[data-modal-confirm]')?.addEventListener('click', submit);

        input?.addEventListener('input', () => {
            error.classList.add('hidden');
            input.classList.remove('border-red-400');
        });

        input?.addEventListener('keydown', (event) => {
            if (event.key === 'Enter') {
                submit();
            }
        });

        overlay.addEventListener('click', (event) => {
            if (event.target === overlay) {
                close(null);
            }
        });

        const handleEscape = (event) => {
            if (event.key === 'Escape') {
                document.removeEventListener('keydown', handleEscape);
                close(null);
            }
        };

        document.addEventListener('keydown', handleEscape);
    });
}