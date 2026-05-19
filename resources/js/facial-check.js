import * as faceapi from 'face-api.js';
import { escapeHtml, showToast } from './components/toast';
import { showConfirmModal, showInputModal } from './components/modal';

const startButton = document.getElementById('start-face-check-btn');
const stopButton = document.getElementById('stop-face-check-btn');
const enrollButton = document.getElementById('enroll-face-btn');
const reloadProfilesButton = document.getElementById('reload-face-profiles-btn');

const video = document.getElementById('face-check-video');
const canvas = document.getElementById('face-check-canvas');

const statusText = document.getElementById('face-check-status');
const presenceStatus = document.getElementById('face-presence-status');
const detectionTimer = document.getElementById('face-detection-timer');
const identityStatus = document.getElementById('face-identity-status');
const identityDistance = document.getElementById('face-identity-distance');

const profilesList = document.getElementById('face-profiles-list');
const profilesCount = document.getElementById('face-profiles-count');

const omniaMessage = document.getElementById('omnia-face-message');
const omniaEvents = document.getElementById('omnia-face-events');

const MODEL_URL = '/models/face-api';

const PRESENCE_CONFIRM_MS = 2000;
const PRESENCE_LOST_MS = 2000;
const MATCH_THRESHOLD = 0.55;
const SEEN_UPDATE_COOLDOWN_MS = 30000;
const OMNIA_EVENT_COOLDOWN_MS = 60000;

let stream = null;
let animationFrameId = null;
let modelsLoaded = false;
let faceMatcher = null;
let savedProfiles = [];

let faceDetectedSince = null;
let faceMissingSince = null;
let presenceConfirmed = false;

let lastRecognizedProfileId = null;
let lastSeenUpdateAt = 0;

const lastOmniaEventsByKey = new Map();

function getCsrfToken() {
    return document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute('content');
}

async function saveOmniaEvent({
    type,
    level = 'info',
    message,
    faceProfileId = null,
    metadata = {},
}) {
    const csrfToken = getCsrfToken();

    if (!csrfToken) {
        return;
    }

    try {
        await fetch('/omnia-events', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                type,
                level,
                message,
                face_profile_id: faceProfileId,
                metadata,
            }),
        });

    } catch (error) {
        console.error('Errore salvataggio evento OmnIa:', error);
    }
}

async function askOmniaBrain({
    eventType,
    message,
    personName = null,
    isTrusted = null,
    metadata = {},
}) {
    const csrfToken = getCsrfToken();

    if (!csrfToken) {
        return null;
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
                event_type: eventType,
                message,
                person_name: personName,
                is_trusted: isTrusted,
                metadata,
            }),
        });

        const data = await response.json();

        if (!response.ok || !data.ok) {
            console.error('Errore OmnIa Brain:', data);
            return null;
        }

        return data.reply;

    } catch (error) {
        console.error('Errore chiamata OmnIa Brain:', error);
        return null;
    }
}

async function generateAndShowOmniaReply({
    eventType,
    baseMessage,
    personName = null,
    isTrusted = null,
    level = 'info',
    metadata = {},
}) {
    setOmniaMessage('OmnIa sta pensando...', 'info');

    const reply = await askOmniaBrain({
        eventType,
        message: baseMessage,
        personName,
        isTrusted,
        metadata,
    });

    if (!reply) {
        return;
    }

    setOmniaMessage(reply, level);

    addOmniaEvent(
        `OmnIa: ${reply}`,
        level,
        `ai-reply-${eventType}-${personName ?? 'unknown'}`
    );

    saveOmniaEvent({
        type: `ai_reply_${eventType}`,
        level,
        message: reply,
        metadata: {
            original_event: eventType,
            person_name: personName,
            is_trusted: isTrusted,
            ...metadata,
        },
    });
}

function setStatus(message, type = 'info') {
    if (!statusText) {
        return;
    }

    const styles = {
        info: 'border-sky-500/40 bg-sky-500/10 text-sky-300',
        success: 'border-emerald-500/40 bg-emerald-500/10 text-emerald-300',
        warning: 'border-yellow-500/40 bg-yellow-500/10 text-yellow-300',
        error: 'border-red-500/40 bg-red-500/10 text-red-300',
    };

    statusText.className = `rounded-xl border px-4 py-3 text-sm font-bold ${styles[type] ?? styles.info}`;
    statusText.innerText = message;
}

function setPresence(message, type = 'neutral') {
    if (!presenceStatus) {
        return;
    }

    const styles = {
        neutral: 'text-slate-300',
        success: 'text-emerald-300',
        warning: 'text-yellow-300',
        error: 'text-red-300',
    };

    presenceStatus.className = `mt-2 text-sm font-bold ${styles[type] ?? styles.neutral}`;
    presenceStatus.innerText = message;
}

function setTimer(seconds) {
    if (!detectionTimer) {
        return;
    }

    detectionTimer.innerText = `${seconds.toFixed(1)}s`;
}

function setIdentity(message, type = 'neutral', distance = null) {
    if (identityStatus) {
        const styles = {
            neutral: 'text-slate-300',
            success: 'text-emerald-300',
            warning: 'text-yellow-300',
            error: 'text-red-300',
            info: 'text-cyan-300',
        };

        identityStatus.className = `mt-2 text-sm font-bold ${styles[type] ?? styles.neutral}`;
        identityStatus.innerText = message;
    }

    if (identityDistance) {
        identityDistance.innerText = distance === null
            ? 'Distanza: -'
            : `Distanza: ${distance.toFixed(3)}`;
    }
}

function setOmniaMessage(message, type = 'info') {
    if (!omniaMessage) {
        return;
    }

    const styles = {
        info: 'text-cyan-300',
        success: 'text-emerald-300',
        warning: 'text-yellow-300',
        error: 'text-red-300',
    };

    omniaMessage.className = `mt-2 text-sm font-bold ${styles[type] ?? styles.info}`;
    omniaMessage.innerText = message;
}

function addOmniaEvent(message, type = 'info', key = null) {
    if (!omniaEvents) {
        return false;
    }

    const eventKey = key ?? message;
    const nowMs = performance.now();
    const lastEventAt = lastOmniaEventsByKey.get(eventKey) ?? 0;

    if (nowMs - lastEventAt < OMNIA_EVENT_COOLDOWN_MS) {
        return false;
    }

    lastOmniaEventsByKey.set(eventKey, nowMs);

    const styles = {
        info: 'border-sky-500/30 bg-sky-500/10 text-sky-200',
        success: 'border-emerald-500/30 bg-emerald-500/10 text-emerald-200',
        warning: 'border-yellow-500/30 bg-yellow-500/10 text-yellow-200',
        error: 'border-red-500/30 bg-red-500/10 text-red-200',
    };

    const now = new Date();
    const time = now.toLocaleTimeString('it-IT', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    });

    const event = document.createElement('div');

    event.className = `rounded-lg border px-3 py-2 ${styles[type] ?? styles.info}`;

    event.innerHTML = `
        <span class="font-bold">${time}</span>
        <span class="ml-2">${escapeHtml(message)}</span>
    `;

    omniaEvents.prepend(event);

    const maxEvents = 10;

    while (omniaEvents.children.length > maxEvents) {
        omniaEvents.lastElementChild.remove();
    }

    return true;
}

function handleOmniaIdentityEvent(profile, distance) {
    if (!profile) {
        const message = 'Attenzione: volto sconosciuto rilevato.';

        setOmniaMessage('Volto sconosciuto rilevato.', 'error');

        const added = addOmniaEvent(
            message,
            'error',
            'unknown-face'
        );

        if (added) {
            saveOmniaEvent({
                type: 'face_unknown',
                level: 'error',
                message,
                metadata: {
                    distance,
                },
            });

            generateAndShowOmniaReply({
                eventType: 'face_unknown',
                baseMessage: message,
                personName: null,
                isTrusted: false,
                level: 'error',
                metadata: {
                    distance,
                },
            });
        }

        return;
    }

    if (profile.is_trusted) {
        const message = `${profile.name} riconosciuto come persona fidata.`;

        setOmniaMessage(
            `Identità confermata: ${profile.name}. Attendo risposta AI...`,
            'success'
        );

        const added = addOmniaEvent(
            `${message} Distanza: ${distance.toFixed(3)}.`,
            'success',
            `trusted-${profile.id}`
        );

        if (added) {
            saveOmniaEvent({
                type: 'face_trusted_recognized',
                level: 'success',
                message,
                faceProfileId: profile.id,
                metadata: {
                    distance,
                    name: profile.name,
                    label: profile.label,
                    is_trusted: profile.is_trusted,
                },
            });

            generateAndShowOmniaReply({
                eventType: 'face_trusted_recognized',
                baseMessage: message,
                personName: profile.name,
                isTrusted: true,
                level: 'success',
                metadata: {
                    distance,
                    label: profile.label,
                    face_profile_id: profile.id,
                },
            });
        }

        return;
    }

    const message = `${profile.name} riconosciuto come persona non fidata.`;

    setOmniaMessage(
        `${profile.name} riconosciuto, ma non è una persona fidata. Attendo risposta AI...`,
        'warning'
    );

    const added = addOmniaEvent(
        `${message} Distanza: ${distance.toFixed(3)}.`,
        'warning',
        `untrusted-${profile.id}`
    );

    if (added) {
        saveOmniaEvent({
            type: 'face_untrusted_recognized',
            level: 'warning',
            message,
            faceProfileId: profile.id,
            metadata: {
                distance,
                name: profile.name,
                label: profile.label,
                is_trusted: profile.is_trusted,
            },
        });

        generateAndShowOmniaReply({
            eventType: 'face_untrusted_recognized',
            baseMessage: message,
            personName: profile.name,
            isTrusted: false,
            level: 'warning',
            metadata: {
                distance,
                label: profile.label,
                face_profile_id: profile.id,
            },
        });
    }
}

function getFaceDetectorOptions() {
    return new faceapi.TinyFaceDetectorOptions({
        inputSize: 224,
        scoreThreshold: 0.5,
    });
}

async function loadModels() {
    if (modelsLoaded) {
        return;
    }

    setStatus('Caricamento modelli face recognition...', 'info');

    await Promise.all([
        faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
        faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL),
        faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL),
    ]);

    modelsLoaded = true;

    await loadFaceProfiles();

    setStatus('Modelli caricati. Pronto.', 'success');
    showToast('Modelli face recognition caricati.', 'success');
}

async function loadFaceProfiles() {
    try {
        const response = await fetch('/face-profiles', {
            method: 'GET',
            headers: {
                'Accept': 'application/json',
            },
            credentials: 'same-origin',
        });

        if (!response.ok) {
            showToast('Errore nel caricamento dei volti salvati.', 'error');
            renderFaceProfiles();
            return;
        }

        const data = await response.json();

        savedProfiles = data.profiles ?? [];

        if (!savedProfiles.length) {
            faceMatcher = null;
            setIdentity('Nessun volto registrato', 'warning');
            renderFaceProfiles();
            updateEnrollButtonText();
            return;
        }

        const labeledDescriptors = savedProfiles.map((profile) => {
            const descriptors = [];

            if (Array.isArray(profile.descriptor)) {
                descriptors.push(new Float32Array(profile.descriptor));
            }

            if (Array.isArray(profile.samples)) {
                profile.samples.forEach((sample) => {
                    if (Array.isArray(sample.descriptor)) {
                        descriptors.push(new Float32Array(sample.descriptor));
                    }
                });
            }

            return new faceapi.LabeledFaceDescriptors(
                String(profile.id),
                descriptors
            );
        }).filter((labeledDescriptor) => labeledDescriptor.descriptors.length > 0);

        if (!labeledDescriptors.length) {
            faceMatcher = null;
            setIdentity('Nessun campione volto valido', 'warning');
            renderFaceProfiles();
            updateEnrollButtonText();
            return;
        }

        faceMatcher = new faceapi.FaceMatcher(
            labeledDescriptors,
            MATCH_THRESHOLD
        );

        setIdentity('Volti caricati. In attesa di riconoscimento...', 'info');

        renderFaceProfiles();
        updateEnrollButtonText();

    } catch (error) {
        console.error(error);
        showToast('Errore nel caricamento dei profili volto.', 'error');
        renderFaceProfiles();
    }
}

function renderFaceProfiles() {
    if (profilesCount) {
        profilesCount.innerText = savedProfiles.length === 0
            ? 'Nessun volto salvato'
            : `${savedProfiles.length} volt${savedProfiles.length === 1 ? 'o' : 'i'} salvat${savedProfiles.length === 1 ? 'o' : 'i'}`;
    }

    if (!profilesList) {
        return;
    }

    if (!savedProfiles.length) {
        profilesList.innerHTML = `
            <div class="rounded-lg border border-slate-800 bg-slate-900 px-3 py-2 text-xs text-slate-400">
                Nessuna persona registrata.
            </div>
        `;
        return;
    }

    profilesList.innerHTML = savedProfiles.map((profile) => `
        <div class="rounded-xl border border-slate-800 bg-slate-900 p-3">
            <div class="flex items-start gap-3">
                <div class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full ${profile.is_trusted ? 'bg-emerald-400' : 'bg-yellow-400'}"></div>

                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-bold text-slate-100">
                        ${profile.is_trusted ? '✅' : '⚠️'} ${escapeHtml(profile.name)}
                    </p>

                    <p class="mt-1 truncate text-xs text-slate-400">
                        ${escapeHtml(profile.label || 'Nessuna etichetta')}
                    </p>

                    <div class="mt-2 grid gap-1 text-[11px] text-slate-500">
                        <p>
                            Ultima vista: ${escapeHtml(profile.last_seen_at || 'Mai')}
                        </p>

                        <p>
                            Campioni: ${profile.samples_count ?? profile.samples?.length ?? 0}
                        </p>
                    </div>
                </div>
            </div>

            <div class="mt-3 flex flex-wrap gap-2">
                <button
                    type="button"
                    class="toggle-trusted-face-profile-btn rounded-lg border ${profile.is_trusted ? 'border-yellow-500/60 text-yellow-300 hover:bg-yellow-950' : 'border-emerald-500/60 text-emerald-300 hover:bg-emerald-950'} px-3 py-2 text-xs font-bold transition"
                    data-face-profile-id="${profile.id}"
                    data-face-profile-trusted="${profile.is_trusted ? '1' : '0'}"
                >
                    ${profile.is_trusted ? 'Rendi non fidato' : 'Rendi fidato'}
                </button>

                <button
                    type="button"
                    class="add-face-sample-btn rounded-lg border border-emerald-500/60 px-3 py-2 text-xs font-bold text-emerald-300 transition hover:bg-emerald-950"
                    data-face-profile-id="${profile.id}"
                >
                    + Campione
                </button>

                <button
                    type="button"
                    class="delete-face-profile-btn rounded-lg border border-red-500/60 px-3 py-2 text-xs font-bold text-red-300 transition hover:bg-red-950"
                    data-face-profile-id="${profile.id}"
                >
                    Elimina
                </button>
            </div>
        </div>
    `).join('');
}

function updateEnrollButtonText() {
    if (!enrollButton) {
        return;
    }

    enrollButton.innerText = savedProfiles.length > 0
        ? 'Registra un altro volto'
        : 'Registra volto';
}

function findProfileById(id) {
    return savedProfiles.find((profile) => String(profile.id) === String(id));
}

function resizeCanvasToVideo() {
    if (!video || !canvas) {
        return null;
    }

    const videoWidth = video.videoWidth;
    const videoHeight = video.videoHeight;

    const canvasWidth = canvas.clientWidth;
    const canvasHeight = canvas.clientHeight;

    if (!videoWidth || !videoHeight || !canvasWidth || !canvasHeight) {
        return null;
    }

    if (canvas.width !== canvasWidth || canvas.height !== canvasHeight) {
        canvas.width = canvasWidth;
        canvas.height = canvasHeight;
    }

    const videoRatio = videoWidth / videoHeight;
    const canvasRatio = canvasWidth / canvasHeight;

    let renderedWidth;
    let renderedHeight;
    let offsetX = 0;
    let offsetY = 0;

    if (videoRatio > canvasRatio) {
        renderedWidth = canvasWidth;
        renderedHeight = canvasWidth / videoRatio;
        offsetY = (canvasHeight - renderedHeight) / 2;
    } else {
        renderedHeight = canvasHeight;
        renderedWidth = canvasHeight * videoRatio;
        offsetX = (canvasWidth - renderedWidth) / 2;
    }

    return {
        videoWidth,
        videoHeight,
        canvasWidth,
        canvasHeight,
        renderedWidth,
        renderedHeight,
        offsetX,
        offsetY,
        scaleX: renderedWidth / videoWidth,
        scaleY: renderedHeight / videoHeight,
    };
}

function clearCanvas() {
    if (!canvas) {
        return;
    }

    const context = canvas.getContext('2d');
    context.clearRect(0, 0, canvas.width, canvas.height);
}

function drawResults(results, displaySize) {
    if (!canvas || !displaySize) {
        return;
    }

    const context = canvas.getContext('2d');

    clearCanvas();

    results.forEach((result) => {
        const box = result.detection.box;

        const x = displaySize.offsetX + box.x * displaySize.scaleX;
        const y = displaySize.offsetY + box.y * displaySize.scaleY;
        const width = box.width * displaySize.scaleX;
        const height = box.height * displaySize.scaleY;

        const label = result.identityLabel || 'Volto';

        const isKnown = label !== 'Sconosciuto' && label !== 'Non registrato' && label !== 'Volto';
        const isTrusted = result.identityTrusted === true;

        const strokeColor = isKnown
            ? (isTrusted ? '#34d399' : '#facc15')
            : '#22d3ee';

        const fillColor = isKnown
            ? (isTrusted ? 'rgba(52, 211, 153, 0.12)' : 'rgba(250, 204, 21, 0.12)')
            : 'rgba(34, 211, 238, 0.12)';

        context.lineWidth = 3;
        context.strokeStyle = strokeColor;
        context.fillStyle = fillColor;

        context.strokeRect(x, y, width, height);
        context.fillRect(x, y, width, height);

        const labelText = result.identityDistance
            ? `${label} (${result.identityDistance.toFixed(3)})`
            : label;

        context.font = 'bold 14px sans-serif';

        const textPaddingX = 8;
        const textPaddingY = 6;
        const textMetrics = context.measureText(labelText);
        const labelWidth = textMetrics.width + textPaddingX * 2;
        const labelHeight = 26;

        const labelX = x;
        const labelY = Math.max(0, y - labelHeight - 4);

        context.fillStyle = strokeColor;
        context.fillRect(labelX, labelY, labelWidth, labelHeight);

        context.fillStyle = '#020617';
        context.fillText(
            labelText,
            labelX + textPaddingX,
            labelY + labelHeight - textPaddingY
        );
    });
}

function updatePresenceState(hasFace) {
    const now = performance.now();

    if (hasFace) {
        faceMissingSince = null;

        if (!faceDetectedSince) {
            faceDetectedSince = now;
        }

        const detectedForMs = now - faceDetectedSince;

        setTimer(detectedForMs / 1000);

        if (!presenceConfirmed && detectedForMs >= PRESENCE_CONFIRM_MS) {
            presenceConfirmed = true;

            setPresence('Presenza confermata', 'success');
            showToast('Presenza confermata: volto stabile rilevato.', 'success');
        }

        if (!presenceConfirmed) {
            setPresence('Volto rilevato, conferma in corso...', 'warning');
        }

        return;
    }

    faceDetectedSince = null;
    setTimer(0);

    if (!faceMissingSince) {
        faceMissingSince = now;
    }

    const missingForMs = now - faceMissingSince;

    if (presenceConfirmed && missingForMs >= PRESENCE_LOST_MS) {
        presenceConfirmed = false;
        lastRecognizedProfileId = null;

        setPresence('Presenza persa', 'error');
        setIdentity(faceMatcher ? 'Non verificata' : 'Nessun volto registrato', faceMatcher ? 'neutral' : 'warning');

        setOmniaMessage('Non rilevo più nessuno davanti alla webcam.', 'warning');

        const added = addOmniaEvent(
            'Presenza persa: nessun volto rilevato.',
            'warning',
            'presence-lost'
        );

        if (added) {
            saveOmniaEvent({
                type: 'presence_lost',
                level: 'warning',
                message: 'Presenza persa: nessun volto rilevato.',
            });
        }

        showToast('Presenza persa: volto non più rilevato.', 'warning');
        return;
    }

    if (!presenceConfirmed) {
        setPresence('Non confermata', 'neutral');
    }
}

async function markProfileSeen(profileId) {
    const now = performance.now();

    if (
        String(lastRecognizedProfileId) === String(profileId) &&
        now - lastSeenUpdateAt < SEEN_UPDATE_COOLDOWN_MS
    ) {
        return;
    }

    lastRecognizedProfileId = profileId;
    lastSeenUpdateAt = now;

    const csrfToken = getCsrfToken();

    if (!csrfToken) {
        return;
    }

    try {
        await fetch(`/face-profiles/${profileId}/seen`, {
            method: 'PATCH',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            credentials: 'same-origin',
        });

    } catch (error) {
        console.error(error);
    }
}

function updateIdentity(results) {
    if (!results.length) {
        setIdentity(faceMatcher ? 'Non verificata' : 'Nessun volto registrato', faceMatcher ? 'neutral' : 'warning');
        return results;
    }

    if (!faceMatcher) {
        setIdentity('Volto rilevato, ma nessuna persona è registrata.', 'warning');

        return results.map((result) => ({
            ...result,
            identityLabel: 'Non registrato',
            identityTrusted: false,
        }));
    }

    let bestKnownMatch = null;
    let bestKnownProfile = null;

    const enrichedResults = results.map((result) => {
        const bestMatch = faceMatcher.findBestMatch(result.descriptor);
        const isKnown = bestMatch.label !== 'unknown';
        const profile = isKnown ? findProfileById(bestMatch.label) : null;

        if (profile && (!bestKnownMatch || bestMatch.distance < bestKnownMatch.distance)) {
            bestKnownMatch = bestMatch;
            bestKnownProfile = profile;
        }

        return {
            ...result,
            identityLabel: profile ? profile.name : 'Sconosciuto',
            identityDistance: bestMatch.distance,
            identityTrusted: profile?.is_trusted ?? false,
            identityProfileId: profile?.id ?? null,
        };
    });

    if (bestKnownMatch && bestKnownProfile) {
        const trustedText = bestKnownProfile.is_trusted
            ? 'Persona fidata'
            : 'Persona non fidata';

        setIdentity(
            `${bestKnownProfile.name} riconosciuto — ${trustedText}`,
            bestKnownProfile.is_trusted ? 'success' : 'warning',
            bestKnownMatch.distance
        );

        handleOmniaIdentityEvent(bestKnownProfile, bestKnownMatch.distance);

        markProfileSeen(bestKnownProfile.id);

    } else {
        const nearest = enrichedResults
            .map((result) => result.identityDistance)
            .filter((distance) => typeof distance === 'number')
            .sort((a, b) => a - b)[0] ?? null;

        setIdentity('Sconosciuto', 'error', nearest);
        handleOmniaIdentityEvent(null, nearest ?? 0);
    }

    return enrichedResults;
}

async function recognizeLoop() {
    if (!video || !stream || !modelsLoaded) {
        return;
    }

    const displaySize = resizeCanvasToVideo();

    const results = await faceapi
        .detectAllFaces(video, getFaceDetectorOptions())
        .withFaceLandmarks()
        .withFaceDescriptors();

    const hasFace = results.length > 0;

    updatePresenceState(hasFace);

    const enrichedResults = updateIdentity(results);

    drawResults(enrichedResults, displaySize);

    if (hasFace) {
        setStatus(`Volto rilevato: ${results.length}`, 'success');
    } else {
        setStatus('Nessun volto rilevato.', 'warning');
        clearCanvas();
    }

    animationFrameId = requestAnimationFrame(recognizeLoop);
}

async function startCamera() {
    if (!video) {
        return;
    }

    try {
        await loadModels();
        await loadFaceProfiles();

        stream = await navigator.mediaDevices.getUserMedia({
            video: {
                facingMode: 'user',
                width: { ideal: 640 },
                height: { ideal: 480 },
            },
            audio: false,
        });

        video.srcObject = stream;

        await video.play();

        startButton?.classList.add('hidden');
        stopButton?.classList.remove('hidden');

        if (enrollButton) {
            enrollButton.disabled = false;
        }

        faceDetectedSince = null;
        faceMissingSince = null;
        presenceConfirmed = false;
        lastRecognizedProfileId = null;
        lastSeenUpdateAt = 0;

        setTimer(0);
        setPresence('Non confermata', 'neutral');
        setStatus('Webcam attiva. Cerco un volto...', 'info');

        showToast('Webcam attivata.', 'success');

        animationFrameId = requestAnimationFrame(recognizeLoop);

    } catch (error) {
        console.error(error);

        setStatus('Impossibile avviare il riconoscimento facciale.', 'error');
        showToast('Permesso webcam negato o modelli non disponibili.', 'error');
    }
}

function stopCamera() {
    if (animationFrameId) {
        cancelAnimationFrame(animationFrameId);
        animationFrameId = null;
    }

    if (stream) {
        stream.getTracks().forEach((track) => track.stop());
        stream = null;
    }

    if (video) {
        video.pause();
        video.srcObject = null;
    }

    clearCanvas();

    startButton?.classList.remove('hidden');
    stopButton?.classList.add('hidden');

    if (enrollButton) {
        enrollButton.disabled = true;
    }

    faceDetectedSince = null;
    faceMissingSince = null;
    presenceConfirmed = false;
    lastRecognizedProfileId = null;
    lastSeenUpdateAt = 0;

    setTimer(0);
    setPresence('Non confermata', 'neutral');
    setStatus('Webcam spenta.', 'info');

    if (faceMatcher) {
        setIdentity('Volti caricati. Webcam spenta.', 'info');
    } else {
        setIdentity('Nessun volto registrato', 'warning');
    }

    showToast('Webcam spenta.', 'info');
}

async function enrollFaceProfile() {
    if (!video || !stream || !modelsLoaded) {
        showToast('Avvia prima la webcam.', 'warning');
        return;
    }

    const csrfToken = getCsrfToken();

    if (!csrfToken) {
        showToast('CSRF token non trovato.', 'error');
        return;
    }

    const name = await showInputModal({
        title: 'Registra volto',
        message: 'Inserisci il nome della persona da far riconoscere a OmnIa.',
        label: 'Nome persona',
        defaultValue: '',
        placeholder: 'Es. Mario',
        confirmText: 'Continua',
        cancelText: 'Annulla',
    });

    if (!name) {
        showToast('Registrazione volto annullata.', 'info');
        return;
    }

    const label = await showInputModal({
        title: 'Etichetta persona',
        message: 'Aggiungi un ruolo o una descrizione breve. Puoi lasciarlo vuoto scrivendo “-”.',
        label: 'Etichetta',
        defaultValue: 'Persona autorizzata',
        placeholder: 'Es. Proprietario, Ospite, Collega',
        confirmText: 'Continua',
        cancelText: 'Annulla',
    });

    if (label === null) {
        showToast('Registrazione volto annullata.', 'info');
        return;
    }

    const notes = await showInputModal({
        title: 'Note persona',
        message: 'Aggiungi una nota opzionale. Puoi lasciarla vuota scrivendo “-”.',
        label: 'Note',
        defaultValue: '-',
        placeholder: 'Es. Admin principale',
        confirmText: 'Registra volto',
        cancelText: 'Annulla',
    });

    if (notes === null) {
        showToast('Registrazione volto annullata.', 'info');
        return;
    }

    try {
        enrollButton.disabled = true;
        enrollButton.innerText = 'Registrazione volto...';

        setStatus('Guarda la webcam. Sto registrando il volto...', 'info');

        const result = await faceapi
            .detectSingleFace(video, getFaceDetectorOptions())
            .withFaceLandmarks()
            .withFaceDescriptor();

        if (!result) {
            showToast('Nessun volto rilevato. Riprova guardando la webcam.', 'warning');
            setStatus('Nessun volto rilevato per la registrazione.', 'warning');
            return;
        }

        const descriptorArray = Array.from(result.descriptor);
        const score = result.detection?.score ?? null;

        const response = await fetch('/face-profiles', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                name: name.trim(),
                label: label.trim() === '-' ? '' : label.trim(),
                notes: notes.trim() === '-' ? '' : notes.trim(),
                descriptor: descriptorArray,
                detection_score: score,
                is_trusted: true,
            }),
        });

        const data = await response.json();

        if (!response.ok) {
            showToast(data.message ?? 'Errore durante il salvataggio del volto.', 'error');
            return;
        }

        await loadFaceProfiles();

        setIdentity(`${data.profile.name} registrato correttamente`, 'success', 0);
        showToast(data.message ?? 'Volto registrato correttamente.', 'success');

    } catch (error) {
        console.error(error);

        showToast('Errore durante la registrazione del volto.', 'error');
        setStatus('Errore durante la registrazione del volto.', 'error');

    } finally {
        enrollButton.disabled = false;
        updateEnrollButtonText();
    }
}

async function addFaceSample(profileId) {
    if (!video || !stream || !modelsLoaded) {
        showToast('Avvia prima la webcam.', 'warning');
        return;
    }

    const csrfToken = getCsrfToken();

    if (!csrfToken) {
        showToast('CSRF token non trovato.', 'error');
        return;
    }

    const profile = findProfileById(profileId);

    const sampleName = await showInputModal({
        title: 'Aggiungi campione volto',
        message: `Registra un nuovo campione per ${profile?.name ?? 'questa persona'}. Cambia leggermente angolazione, distanza o luce per migliorare il riconoscimento.`,
        label: 'Nome campione',
        defaultValue: `Campione ${(profile?.samples_count ?? profile?.samples?.length ?? 0) + 1}`,
        placeholder: 'Es. Frontale, luce laterale, con occhiali',
        confirmText: 'Registra',
        cancelText: 'Annulla',
    });

    if (!sampleName) {
        showToast('Aggiunta campione annullata.', 'info');
        return;
    }

    try {
        setStatus('Guarda la webcam. Sto registrando un nuovo campione...', 'info');

        const result = await faceapi
            .detectSingleFace(video, getFaceDetectorOptions())
            .withFaceLandmarks()
            .withFaceDescriptor();

        if (!result) {
            showToast('Nessun volto rilevato. Riprova guardando la webcam.', 'warning');
            setStatus('Nessun volto rilevato per il campione.', 'warning');
            return;
        }

        const descriptorArray = Array.from(result.descriptor);
        const score = result.detection?.score ?? null;

        const response = await fetch(`/face-profiles/${profileId}/samples`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                name: sampleName.trim(),
                descriptor: descriptorArray,
                detection_score: score,
            }),
        });

        const data = await response.json();

        if (!response.ok) {
            showToast(data.message ?? 'Errore durante il salvataggio del campione.', 'error');
            return;
        }

        showToast(data.message ?? 'Campione volto aggiunto.', 'success');

        await loadFaceProfiles();

    } catch (error) {
        console.error(error);
        showToast('Errore durante l’aggiunta del campione.', 'error');
    }
}

async function toggleTrustedFaceProfile(profileId, currentTrustedValue) {
    const csrfToken = getCsrfToken();

    if (!csrfToken) {
        showToast('CSRF token non trovato.', 'error');
        return;
    }

    const profile = findProfileById(profileId);
    const nextTrustedValue = !currentTrustedValue;

    const confirmed = await showConfirmModal({
        title: nextTrustedValue ? 'Rendi persona fidata' : 'Rendi persona non fidata',
        message: nextTrustedValue
            ? `Vuoi impostare ${profile?.name ?? 'questa persona'} come persona fidata?`
            : `Vuoi impostare ${profile?.name ?? 'questa persona'} come persona non fidata? OmnIa continuerà a riconoscerla, ma non la considererà autorizzata.`,
        confirmText: nextTrustedValue ? 'Rendi fidata' : 'Rendi non fidata',
        cancelText: 'Annulla',
        type: nextTrustedValue ? 'info' : 'warning',
    });

    if (!confirmed) {
        showToast('Operazione annullata.', 'info');
        return;
    }

    try {
        const response = await fetch(`/face-profiles/${profileId}/trusted`, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            credentials: 'same-origin',
            body: JSON.stringify({
                is_trusted: nextTrustedValue,
            }),
        });

        const data = await response.json();

        if (!response.ok) {
            showToast(data.message ?? 'Errore durante l’aggiornamento della fiducia.', 'error');
            return;
        }

        showToast(data.message ?? 'Profilo aggiornato.', 'success');

        await loadFaceProfiles();

    } catch (error) {
        console.error(error);
        showToast('Errore durante l’aggiornamento della persona.', 'error');
    }
}

async function deleteFaceProfile(profileId) {
    const csrfToken = getCsrfToken();

    if (!csrfToken) {
        showToast('CSRF token non trovato.', 'error');
        return;
    }

    const profile = findProfileById(profileId);

    const confirmed = await showConfirmModal({
        title: 'Elimina volto',
        message: `Vuoi davvero eliminare il volto salvato${profile ? ` di ${profile.name}` : ''}?`,
        confirmText: 'Elimina',
        cancelText: 'Annulla',
        type: 'danger',
    });

    if (!confirmed) {
        showToast('Eliminazione annullata.', 'info');
        return;
    }

    const response = await fetch(`/face-profiles/${profileId}`, {
        method: 'DELETE',
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
        },
        credentials: 'same-origin',
    });

    if (!response.ok) {
        showToast('Errore durante l’eliminazione del volto.', 'error');
        return;
    }

    showToast('Volto eliminato correttamente.', 'success');

    await loadFaceProfiles();
}

startButton?.addEventListener('click', startCamera);
stopButton?.addEventListener('click', stopCamera);
enrollButton?.addEventListener('click', enrollFaceProfile);
reloadProfilesButton?.addEventListener('click', loadFaceProfiles);

profilesList?.addEventListener('click', async (event) => {
    const toggleTrustedButton = event.target.closest('.toggle-trusted-face-profile-btn');

    if (toggleTrustedButton) {
        await toggleTrustedFaceProfile(
            toggleTrustedButton.dataset.faceProfileId,
            toggleTrustedButton.dataset.faceProfileTrusted === '1'
        );
        return;
    }

    const addSampleButton = event.target.closest('.add-face-sample-btn');

    if (addSampleButton) {
        await addFaceSample(addSampleButton.dataset.faceProfileId);
        return;
    }

    const deleteButton = event.target.closest('.delete-face-profile-btn');

    if (!deleteButton) {
        return;
    }

    await deleteFaceProfile(deleteButton.dataset.faceProfileId);
});

if (enrollButton) {
    enrollButton.disabled = true;
}

setStatus('Webcam non attiva.', 'info');
setPresence('Non confermata', 'neutral');
setTimer(0);
setIdentity('In attesa dei modelli...', 'neutral');
setOmniaMessage('In attesa di riconoscimento...', 'info');
renderFaceProfiles();
addOmniaEvent('Modulo visione inizializzato.', 'info', 'vision-ready');