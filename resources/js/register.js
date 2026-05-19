import { showToast } from './components/toast';

const form = document.getElementById('register-form');
const submitButton = document.getElementById('register-btn');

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

async function register(event) {
    event.preventDefault();

    if (!form || !submitButton) {
        return;
    }

    clearErrors();

    const csrfToken = getCsrfToken();

    if (!csrfToken) {
        showToast('CSRF token non trovato.', 'error');
        return;
    }

    const formData = new FormData(form);

    try {
        submitButton.disabled = true;
        submitButton.innerText = 'Creazione account...';

        const response = await fetch('/register', {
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

        showToast(data.message ?? 'Account creato correttamente.', 'success');

        setTimeout(() => {
            window.location.href = data.redirect ?? '/';
        }, 600);

    } catch (error) {
        console.error(error);
        showToast('Errore durante la registrazione.', 'error');

    } finally {
        submitButton.disabled = false;
        submitButton.innerText = 'Crea account';
    }
}

form?.addEventListener('submit', register);