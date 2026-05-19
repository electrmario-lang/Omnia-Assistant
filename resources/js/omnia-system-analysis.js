import { showToast } from './components/toast';

const analysisButton = document.getElementById('omnia-system-analysis-btn');
const analysisCard = document.getElementById('omnia-system-analysis-card');
const analysisResponse = document.getElementById('omnia-system-analysis-response');
const analysisModel = document.getElementById('omnia-system-analysis-model');

let lastAnalysisAt = 0;
const ANALYSIS_COOLDOWN_MS = 8000;

function getCsrfToken() {
    return document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute('content');
}

function setLoading(isLoading) {
    if (!analysisButton) {
        return;
    }

    analysisButton.disabled = isLoading;
    analysisButton.innerText = isLoading
        ? 'OmnIa sta analizzando...'
        : 'Chiedi analisi a OmnIa';
}

function setAnalysisModel(data) {
    if (!analysisModel) {
        return;
    }

    analysisModel.innerText = data.cached
        ? `${data.provider ?? 'AI'} · ${data.model ?? ''} · cache`
        : `${data.provider ?? 'AI'} · ${data.model ?? ''}`;
}

async function askSystemAnalysis() {
    const now = Date.now();

    if (now - lastAnalysisAt < ANALYSIS_COOLDOWN_MS) {
        showToast('Aspetta qualche secondo prima di richiedere una nuova analisi.', 'warning');
        return;
    }

    lastAnalysisAt = now;

    const csrfToken = getCsrfToken();

    if (!csrfToken) {
        showToast('CSRF token non trovato.', 'error');
        return;
    }

    setLoading(true);

    if (analysisCard) {
        analysisCard.classList.remove('hidden');
    }

    if (analysisResponse) {
        analysisResponse.innerText = 'Sto analizzando eventi recenti, warning, errori e stato operativo...';
    }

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
                event_type: 'system_analysis_request',
                message: 'Analizza lo stato attuale del sistema OmnIa usando eventi recenti, warning, errori, memorie e riepilogo operativo. Dimmi in modo breve cosa va bene, cosa richiede attenzione e cosa consigli di controllare.',
                metadata: {
                    source: 'dashboard.overview.system_status_card',
                    action: 'manual_system_analysis',
                },
            }),
        });

        const data = await response.json();

        console.log('Analisi sistema OmnIa:', data);

        if (!response.ok || !data.ok) {
            const errorMessage = data.message ?? 'Errore durante analisi sistema.';

            if (response.status === 429) {
                if (analysisResponse) {
                    analysisResponse.innerText = 'Limite AI temporaneo raggiunto. Gemini non può rispondere ora: riprova tra qualche minuto o usa Ollama quando lo collegheremo.';
                }

                showToast('Limite AI temporaneo raggiunto.', 'warning');

                if (data.error) {
                    console.warn('Quota AI:', data.error);
                }

                window.dispatchEvent(new CustomEvent('omnia-ai-status-refresh'));
                return;
            }

            if (analysisResponse) {
                analysisResponse.innerText = errorMessage;
            }

            if (data.error) {
                console.error(data.error);
            }

            showToast(errorMessage, 'error');
            return;
        }

        if (analysisResponse) {
            analysisResponse.innerText = data.reply ?? 'OmnIa non ha prodotto una risposta.';
        }

        setAnalysisModel(data);

        showToast(
            data.cached ? 'Analisi recuperata dalla cache.' : 'Analisi sistema completata.',
            'success'
        );

    } catch (error) {
        console.error('Errore analisi sistema OmnIa:', error);

        if (analysisResponse) {
            analysisResponse.innerText = 'Errore di comunicazione con OmnIa AI.';
        }

        showToast('Errore di comunicazione con OmnIa AI.', 'error');
    } finally {
        setLoading(false);
    }
}

analysisButton?.addEventListener('click', askSystemAnalysis);