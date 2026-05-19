import { showToast } from './components/toast';
import { showConfirmModal } from './components/modal';

const form = document.getElementById('change-password-form');
const submitButton = document.getElementById('change-password-btn');

function getCsrfToken() {
    return document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute('content');
}

function clearErrors() {
    document.querySelectorAll('[data-error-for]').forEach((element) => {
        element.classList.add('hidden');
        element.innerText = '';
    });

    form?.querySelectorAll('input').forEach((input) => {
        input.classList.remove('border-red-400');
    });
}

function showErrors(errors = {}) {
    Object.entries(errors).forEach(([field, messages]) => {
        const errorElement = document.querySelector(`[data-error-for="${field}"]`);
        const input = form?.querySelector(`[name="${field}"]`);

        if (!errorElement) {
            return;
        }

        errorElement.innerText = messages[0] ?? 'Campo non valido.';
        errorElement.classList.remove('hidden');

        input?.classList.add('border-red-400');
    });
}

async function changePassword(event) {
    event.preventDefault();

    if (!form || !submitButton) {
        return;
    }

    clearErrors();

    const confirmed = await showConfirmModal({
        title: 'Aggiorna password',
        message: 'Vuoi davvero cambiare la password del tuo account?',
        confirmText: 'Aggiorna',
        cancelText: 'Annulla',
        type: 'info',
    });

    if (!confirmed) {
        showToast('Aggiornamento password annullato.', 'info');
        return;
    }

    const csrfToken = getCsrfToken();

    if (!csrfToken) {
        showToast('CSRF token non trovato.', 'error');
        return;
    }

    const formData = new FormData(form);

    try {
        submitButton.disabled = true;
        submitButton.innerText = 'Aggiornamento...';

        const response = await fetch('/impostazioni/password', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            credentials: 'same-origin',
            body: formData,
        });

        const data = await response.json();

        if (!response.ok) {
            showErrors(data.errors ?? {});
            showToast(data.message ?? 'Controlla i campi inseriti.', 'error');
            return;
        }

        form.reset();

        showToast(data.message ?? 'Password aggiornata correttamente.', 'success');

    } catch (error) {
        console.error(error);
        showToast('Errore durante l’aggiornamento della password.', 'error');

    } finally {
        submitButton.disabled = false;
        submitButton.innerText = 'Aggiorna password';
    }
}

form?.addEventListener('submit', changePassword);