import { Passkeys } from '@laravel/passkeys';
import { escapeHtml, showToast } from './components/toast';
import { showConfirmModal, showInputModal } from './components/modal';

const registerButton = document.getElementById('register-passkey-btn');
const showButton = document.getElementById('show-passkeys-btn');
const listContainer = document.getElementById('passkeys-list');

let isListVisible = false;

async function confirmWithPasskey() {
    try {
        showToast('Conferma la tua identità con passkey...', 'info');

        await Passkeys.verify({
            routes: {
                options: '/passkeys/confirm/options',
                submit: '/passkeys/confirm',
            },
        });

        showToast('Identità confermata.', 'success');

        return true;
    } catch (error) {
        console.error(error);

        showToast(
            'Conferma con passkey annullata o non riuscita.',
            'warning'
        );

        return false;
    }
}

function getCsrfToken() {
    return document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute('content');
}

function guessDeviceName() {
    const userAgent = navigator.userAgent || '';

    if (userAgent.includes('Windows')) {
        return 'PC Windows';
    }

    if (userAgent.includes('Android')) {
        return 'Telefono Android';
    }

    if (userAgent.includes('iPhone')) {
        return 'iPhone';
    }

    if (userAgent.includes('iPad')) {
        return 'iPad';
    }

    if (userAgent.includes('Mac')) {
        return 'Mac';
    }

    if (userAgent.includes('Linux')) {
        return 'PC Linux';
    }

    return 'Dispositivo personale';
}

function showList() {
    if (!listContainer || !showButton) {
        return;
    }

    isListVisible = true;
    listContainer.classList.remove('hidden');
    showButton.innerText = 'Nascondi passkey';
}

function hideList() {
    if (!listContainer || !showButton) {
        return;
    }

    isListVisible = false;
    listContainer.classList.add('hidden');
    showButton.innerText = 'Mostra passkey';
}

async function loadPasskeys() {
    if (!listContainer) {
        return;
    }

    showList();

    listContainer.innerHTML = `
        <div class="rounded-xl border border-slate-700 bg-slate-950 p-4 text-sm text-slate-400">
            Caricamento passkey...
        </div>
    `;

    const response = await fetch('/user/passkeys/list', {
        method: 'GET',
        headers: {
            'Accept': 'application/json',
        },
        credentials: 'same-origin',
    });

    if (!response.ok) {
        listContainer.innerHTML = `
            <div class="rounded-xl border border-red-800 bg-red-950/40 p-4 text-sm text-red-300">
                Errore nel caricamento delle passkey.
            </div>
        `;

        showToast('Errore nel caricamento delle passkey.', 'error');

        return;
    }

    const data = await response.json();
    const passkeys = data.passkeys ?? [];

    if (passkeys.length === 0) {
        listContainer.innerHTML = `
            <div class="rounded-xl border border-slate-700 bg-slate-950 p-4 text-sm text-slate-400">
                Non hai ancora nessuna passkey salvata.
            </div>
        `;
        return;
    }

    listContainer.innerHTML = passkeys.map((passkey) => `
        <div class="flex flex-col gap-4 rounded-xl border border-slate-700 bg-slate-950 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="font-bold text-slate-100">
                    ${escapeHtml(passkey.name || 'Passkey senza nome')}
                </p>

                <p class="mt-1 text-xs text-slate-400">
                    Creata: ${escapeHtml(passkey.created_at || 'Non disponibile')}
                </p>

                <p class="mt-1 text-xs text-slate-400">
                    Ultimo utilizzo: ${escapeHtml(passkey.last_used_at || 'Mai usata')}
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    class="rename-passkey-btn rounded-lg border border-sky-500 px-3 py-2 text-xs font-bold text-sky-300 transition hover:bg-sky-950"
                    data-passkey-id="${escapeHtml(passkey.id)}"
                    data-passkey-name="${escapeHtml(passkey.name || 'Passkey')}"
                >
                    Rinomina
                </button>

                <button
                    type="button"
                    class="reset-passkey-btn rounded-lg border border-yellow-500 px-3 py-2 text-xs font-bold text-yellow-300 transition hover:bg-yellow-950"
                    data-passkey-id="${escapeHtml(passkey.id)}"
                    data-passkey-name="${escapeHtml(passkey.name || 'Passkey')}"
                >
                    Resetta
                </button>

                <button
                    type="button"
                    class="delete-passkey-btn rounded-lg border border-red-500 px-3 py-2 text-xs font-bold text-red-300 transition hover:bg-red-950"
                    data-passkey-id="${escapeHtml(passkey.id)}"
                >
                    Rimuovi
                </button>
            </div>
        </div>
    `).join('');
}

async function registerPasskey(customDefaultName = null, reloadAfterRegister = true) {
    if (!registerButton) {
        return false;
    }

    const defaultName = customDefaultName ?? guessDeviceName();

    const name = await showInputModal({
        title: 'Nome dispositivo',
        message: 'Dai un nome riconoscibile a questa passkey, ad esempio PC Windows, iPhone o Telefono Android.',
        label: 'Nome passkey',
        defaultValue: defaultName,
        placeholder: 'Es. PC Windows Mario',
        confirmText: 'Continua',
        cancelText: 'Annulla',
    });

    if (!name) {
        showToast('Registrazione annullata.', 'info');
        return false;
    }

    try {
        registerButton.disabled = true;
        registerButton.innerText = 'Apertura passkey...';

        await Passkeys.register({
            name: name.trim(),
        });

        registerButton.innerText = 'Passkey salvata';

        showToast('Passkey registrata correttamente.', 'success');

        if (reloadAfterRegister) {
            await loadPasskeys();
        }

        setTimeout(() => {
            registerButton.disabled = false;
            registerButton.innerText = 'Registra nuova passkey';
        }, 1000);

        return true;

    } catch (error) {
        console.error(error);

        showToast(
            'Registrazione passkey non riuscita: ' + (error.message ?? error),
            'error'
        );

        registerButton.disabled = false;
        registerButton.innerText = 'Registra nuova passkey';

        return false;
    }
}

async function deletePasskey(passkeyId, askConfirm = true, requirePasskeyConfirm = true) {
    const csrfToken = getCsrfToken();

    if (!csrfToken) {
        showToast('CSRF token non trovato.', 'error');
        return false;
    }

    if (askConfirm) {
        const confirmed = await showConfirmModal({
            title: 'Rimuovi passkey',
            message: 'Vuoi davvero rimuovere questa passkey? Dopo dovrai confermare la tua identità con passkey.',
            confirmText: 'Rimuovi',
            cancelText: 'Annulla',
            type: 'danger',
        });

        if (!confirmed) {
            showToast('Rimozione annullata.', 'info');
            return false;
        }
    }

    if (requirePasskeyConfirm) {
        const verified = await confirmWithPasskey();

        if (!verified) {
            return false;
        }
    }

    const response = await fetch(`/user/passkeys/${passkeyId}`, {
        method: 'DELETE',
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
        },
        credentials: 'same-origin',
    });

    if (!response.ok) {
        showToast('Errore durante la rimozione della passkey.', 'error');
        return false;
    }

    showToast('Passkey rimossa correttamente.', 'success');

    await loadPasskeys();

    return true;
}

async function renamePasskey(passkeyId, oldName) {
    const csrfToken = getCsrfToken();

    if (!csrfToken) {
        showToast('CSRF token non trovato.', 'error');
        return;
    }

    const newName = await showInputModal({
        title: 'Rinomina passkey',
        message: 'Scegli un nome riconoscibile per questa passkey.',
        label: 'Nome passkey',
        defaultValue: oldName,
        placeholder: 'Es. PC Windows Mario',
        confirmText: 'Salva',
        cancelText: 'Annulla',
    });

    if (!newName) {
        showToast('Rinomina annullata.', 'info');
        return;
    }

    if (newName.trim() === oldName.trim()) {
        showToast('Il nome non è cambiato.', 'info');
        return;
    }

    const response = await fetch(`/user/passkeys/${passkeyId}/rename`, {
        method: 'PATCH',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
        },
        credentials: 'same-origin',
        body: JSON.stringify({
            name: newName.trim(),
        }),
    });

    if (!response.ok) {
        showToast('Errore durante la rinomina della passkey.', 'error');
        return;
    }

    showToast('Passkey rinominata correttamente.', 'success');

    await loadPasskeys();
}

async function resetPasskey(passkeyId, oldName) {
    const confirmed = await showConfirmModal({
        title: `Resetta ${oldName}`,
        message: 'Prima verrà creata una nuova passkey. Solo se la nuova passkey viene salvata correttamente, quella vecchia verrà rimossa. Se stai usando lo stesso dispositivo, il browser potrebbe bloccare la registrazione perché esiste già una passkey su questo dispositivo.',
        confirmText: 'Procedi',
        cancelText: 'Annulla',
        type: 'warning',
    });

    if (!confirmed) {
        showToast('Reset annullato.', 'info');
        return;
    }

    const registered = await registerPasskey(oldName, false);

    if (!registered) {
        showToast('Reset annullato: la vecchia passkey è rimasta attiva.', 'warning');
        await loadPasskeys();
        return;
    }

    const deleted = await deletePasskey(passkeyId, false, false);

    if (!deleted) {
        showToast(
            'Nuova passkey creata, ma non sono riuscito a rimuovere quella vecchia. Puoi rimuoverla manualmente.',
            'warning'
        );

        await loadPasskeys();
        return;
    }

    await loadPasskeys();

    showToast('Passkey resettata correttamente.', 'success');
}

registerButton?.addEventListener('click', () => {
    registerPasskey();
});

showButton?.addEventListener('click', async () => {
    if (isListVisible) {
        hideList();
        return;
    }

    await loadPasskeys();
});

listContainer?.addEventListener('click', async (event) => {
    const renameButton = event.target.closest('.rename-passkey-btn');

    if (renameButton) {
        await renamePasskey(
            renameButton.dataset.passkeyId,
            renameButton.dataset.passkeyName
        );
        return;
    }

    const deleteButton = event.target.closest('.delete-passkey-btn');

    if (deleteButton) {
        await deletePasskey(deleteButton.dataset.passkeyId);
        return;
    }

    const resetButton = event.target.closest('.reset-passkey-btn');

    if (resetButton) {
        await resetPasskey(
            resetButton.dataset.passkeyId,
            resetButton.dataset.passkeyName
        );
    }
});