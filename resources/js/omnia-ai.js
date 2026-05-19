import { showToast } from './components/toast';

let lastRequestAt = 0;
const REQUEST_COOLDOWN_MS = 4000;

function getCsrfToken() {
    return document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute('content');
}

function getElements() {
    return {
        messageInput: document.getElementById('omnia-ai-message'),
        sendButton: document.getElementById('omnia-ai-send-btn'),
        statusText: document.getElementById('omnia-ai-status'),
        responseCard: document.getElementById('omnia-ai-response-card'),
        responseBox: document.getElementById('omnia-ai-response'),
        providerBadge: document.getElementById('omnia-ai-provider'),
    };
}

function setLoading(isLoading) {
    const { sendButton, statusText } = getElements();

    if (sendButton) {
        sendButton.disabled = isLoading;
        sendButton.innerText = isLoading ? 'OmnIa sta pensando...' : 'Chiedi a OmnIa';
    }

    if (statusText) {
        statusText.innerText = isLoading
            ? 'Sto inviando il messaggio al cervello AI...'
            : 'In attesa di un comando.';
    }
}

function setProviderBadge(providerBadge, data) {
    if (!providerBadge) {
        return;
    }

    providerBadge.innerText = data.cached
        ? `${data.provider ?? 'AI'} · ${data.model ?? ''} · cache`
        : `${data.provider ?? 'AI'} · ${data.model ?? ''}`;
}

async function askOmnia() {
    const now = Date.now();

    if (now - lastRequestAt < REQUEST_COOLDOWN_MS) {
        showToast('Aspetta qualche secondo prima di inviare un altro comando.', 'warning');
        return;
    }

    lastRequestAt = now;

    const {
        messageInput,
        statusText,
        responseCard,
        responseBox,
        providerBadge,
    } = getElements();

    const message = messageInput?.value?.trim();

    if (!message) {
        showToast('Scrivi prima un messaggio per OmnIa.', 'warning');
        return;
    }

    const csrfToken = getCsrfToken();

    if (!csrfToken) {
        showToast('CSRF token non trovato.', 'error');
        return;
    }

    setLoading(true);

    try {
        const response = await fetch('/omnia/think', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                event_type: 'manual_command',
                message,
                metadata: {
                    source: 'dashboard.commands',
                },
            }),
        });

        const data = await response.json();

        console.log('Risposta /omnia/think:', data);

        if (!response.ok || !data.ok) {
            const errorMessage = data.message ?? 'Errore durante la risposta AI.';

            if (response.status === 429) {
                showToast('Limite AI temporaneo raggiunto. Riprova tra qualche minuto.', 'warning');

                if (statusText) {
                    statusText.innerText = 'Limite AI temporaneo raggiunto. Riprova tra qualche minuto.';
                }

                if (responseCard && responseBox) {
                    responseCard.classList.remove('hidden');
                    responseBox.innerText = 'Gemini ha risposto che la quota o il limite temporaneo è stato raggiunto. OmnIa non è rotta: bisogna aspettare qualche minuto o usare un modello locale con Ollama.';
                }

                if (data.error) {
                    console.warn('Quota AI:', data.error);
                }

                window.dispatchEvent(new CustomEvent('omnia-ai-status-refresh'));
                return;
            }

            showToast(errorMessage, 'error');

            if (statusText) {
                statusText.innerText = errorMessage;
            }

            if (responseCard && responseBox) {
                responseCard.classList.remove('hidden');
                responseBox.innerText = errorMessage;
            }

            if (data.error) {
                console.error('Errore AI:', data.error);
            }

            return;
        }

        responseCard?.classList.remove('hidden');

        if (responseBox) {
            responseBox.innerText = data.reply ?? 'OmnIa non ha prodotto una risposta.';
        }

        setProviderBadge(providerBadge, data);

        if (statusText) {
            statusText.innerText = data.cached
                ? 'Risposta recuperata dalla cache.'
                : 'Risposta generata correttamente.';
        }

        showToast(
            data.cached ? 'Risposta recuperata dalla cache.' : 'OmnIa ha risposto.',
            'success'
        );

    } catch (error) {
        console.error('Errore comunicazione OmnIa AI:', error);
        showToast('Errore di comunicazione con OmnIa AI.', 'error');

        const { statusText, responseCard, responseBox } = getElements();

        if (statusText) {
            statusText.innerText = 'Errore di comunicazione con OmnIa AI.';
        }

        if (responseCard && responseBox) {
            responseCard.classList.remove('hidden');
            responseBox.innerText = 'Errore di comunicazione con OmnIa AI.';
        }
    } finally {
        setLoading(false);
    }
}

document.addEventListener('click', function (event) {
    const button = event.target.closest('#omnia-ai-send-btn');

    if (!button) {
        return;
    }

    askOmnia();
});

document.addEventListener('keydown', function (event) {
    const input = event.target.closest('#omnia-ai-message');

    if (!input) {
        return;
    }

    if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
        askOmnia();
    }
});

document.addEventListener('click', function (event) {
    const exampleButton = event.target.closest('[data-command-example]');

    if (!exampleButton) {
        return;
    }

    const { messageInput } = getElements();

    if (!messageInput) {
        return;
    }

    messageInput.value = exampleButton.dataset.commandExample ?? '';
    messageInput.focus();
});