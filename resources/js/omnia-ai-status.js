const AI_STATUS_ENDPOINT = '/omnia/ai/status';
const CHECK_INTERVAL_MS = 60000;

function getBadge() {
    return document.getElementById('omnia-ai-status-badge');
}

function setBadgeState(status, label, extra = '') {
    const badge = getBadge();

    if (!badge) {
        return;
    }

    const states = {
        active: {
            className: 'rounded-full border border-emerald-500/40 bg-emerald-500/10 px-3 py-1 text-xs font-bold text-emerald-300',
            text: '✅ AI attiva',
        },
        paused: {
            className: 'rounded-full border border-yellow-500/40 bg-yellow-500/10 px-3 py-1 text-xs font-bold text-yellow-300',
            text: '⚠️ AI in pausa quota',
        },
        checking: {
            className: 'rounded-full border border-cyan-500/40 bg-cyan-500/10 px-3 py-1 text-xs font-bold text-cyan-300',
            text: '🔄 Controllo AI...',
        },
        offline: {
            className: 'rounded-full border border-red-500/40 bg-red-500/10 px-3 py-1 text-xs font-bold text-red-300',
            text: '❌ AI non disponibile',
        },
    };

    const state = states[status] ?? states.offline;

    badge.className = state.className;
    badge.innerText = extra ? `${label || state.text} · ${extra}` : (label || state.text);
}

async function refreshAiStatus() {
    const badge = getBadge();

    if (!badge) {
        return;
    }

    setBadgeState('checking', '🔄 Controllo AI...');

    try {
        const response = await fetch(AI_STATUS_ENDPOINT, {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
            },
            credentials: 'same-origin',
        });

        const data = await response.json();

        if (!response.ok || !data.ok) {
            setBadgeState('offline', '❌ AI non disponibile');
            return;
        }

        if (data.status === 'paused') {
            setBadgeState(
                'paused',
                '⚠️ AI in pausa quota',
                data.blocked_until_label ? `fino ${data.blocked_until_label}` : ''
            );

            return;
        }

        setBadgeState('active', '✅ AI attiva');

    } catch (error) {
        console.error('Errore controllo stato AI:', error);
        setBadgeState('offline', '❌ AI non disponibile');
    }
}

refreshAiStatus();

setInterval(refreshAiStatus, CHECK_INTERVAL_MS);

window.addEventListener('omnia-ai-status-refresh', refreshAiStatus);