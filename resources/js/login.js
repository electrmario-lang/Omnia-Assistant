import { Passkeys } from '@laravel/passkeys';
import { showToast } from './components/toast';

const passkeyLoginButton = document.getElementById('passkey-login-btn');

async function loginWithPasskey() {
    if (!passkeyLoginButton) {
        return;
    }

    const originalText = passkeyLoginButton.innerText;

    try {
        passkeyLoginButton.disabled = true;
        passkeyLoginButton.innerText = 'Apertura passkey...';

        showToast('Apro la verifica con passkey...', 'info');

        const response = await Passkeys.verify();

        showToast('Accesso effettuato correttamente.', 'success');

        setTimeout(() => {
            window.location.href = response.redirect ?? '/';
        }, 500);

    } catch (error) {
        console.error(error);

        const message = error.message ?? '';

        if (
            message.toLowerCase().includes('cancel') ||
            message.toLowerCase().includes('aborted') ||
            message.toLowerCase().includes('not allowed') ||
            message.toLowerCase().includes('timed out')
        ) {
            showToast('Accesso con passkey annullato.', 'warning');
        } else {
            showToast('Accesso con passkey non riuscito.', 'error');
        }

        passkeyLoginButton.disabled = false;
        passkeyLoginButton.innerText = originalText;
    }
}

passkeyLoginButton?.addEventListener('click', loginWithPasskey);