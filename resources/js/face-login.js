import * as faceapi from 'face-api.js';
import { showToast } from './components/toast';

const video = document.getElementById('face-login-video');
const canvas = document.getElementById('face-login-canvas');
const gate = document.getElementById('face-login-gate');
const authPanel = document.getElementById('login-auth-panel');
const statusText = document.getElementById('face-login-status');
const timerText = document.getElementById('face-login-timer');
const retryButton = document.getElementById('face-login-retry-btn');

const MODEL_URL = '/models/face-api';
const TRUSTED_CONFIRM_MS = 2000;

let stream = null;
let animationFrameId = null;
let modelsLoaded = false;
let trustedSince = null;
let unlocked = false;
let lastVerifyAt = 0;
let lastTrustedProfile = null;

function getCsrfToken() {
    return document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute('content');
}

function setStatus(message, type = 'info') {
    if (!statusText) {
        return;
    }

    const styles = {
        info: 'text-cyan-300',
        success: 'text-emerald-300',
        warning: 'text-yellow-300',
        error: 'text-red-300',
    };

    statusText.className = `text-sm font-bold ${styles[type] ?? styles.info}`;
    statusText.innerText = message;
}

function setTimer(message) {
    if (!timerText) {
        return;
    }

    timerText.innerText = message;
}

async function loadModels() {
    if (modelsLoaded) {
        return;
    }

    setStatus('Carico il sistema di visione...', 'info');

    await Promise.all([
        faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL),
        faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL),
        faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL),
    ]);

    modelsLoaded = true;
}

function getFaceDetectorOptions() {
    return new faceapi.TinyFaceDetectorOptions({
        inputSize: 416,
        scoreThreshold: 0.5,
    });
}

function resizeCanvasToVideo() {
    if (!video || !canvas) {
        return null;
    }

    const width = video.clientWidth;
    const height = video.clientHeight;

    if (!width || !height) {
        return null;
    }

    if (canvas.width !== width || canvas.height !== height) {
        canvas.width = width;
        canvas.height = height;
    }

    return {
        width,
        height,
    };
}

function clearCanvas() {
    if (!canvas) {
        return;
    }

    const context = canvas.getContext('2d');
    context.clearRect(0, 0, canvas.width, canvas.height);
}

function drawFaceBox(result) {
    if (!canvas || !result) {
        clearCanvas();
        return;
    }

    const displaySize = resizeCanvasToVideo();

    if (!displaySize) {
        return;
    }

    const resized = faceapi.resizeResults(result, displaySize);
    const box = resized.detection.box;
    const context = canvas.getContext('2d');

    clearCanvas();

    context.lineWidth = 3;
    context.strokeStyle = '#22d3ee';
    context.fillStyle = 'rgba(34, 211, 238, 0.12)';

    context.strokeRect(box.x, box.y, box.width, box.height);
    context.fillRect(box.x, box.y, box.width, box.height);
}

async function verifyFace(descriptor) {
    const csrfToken = getCsrfToken();

    if (!csrfToken) {
        return {
            trusted: false,
            message: 'CSRF token non trovato.',
        };
    }

    const response = await fetch('/login/face/verify', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
        },
        credentials: 'same-origin',
        body: JSON.stringify({
            descriptor: Array.from(descriptor),
        }),
    });

    const data = await response.json();

    if (!response.ok) {
        return {
            trusted: false,
            message: data.message ?? 'Errore durante la verifica del volto.',
        };
    }

    return data;
}

function unlockLogin() {
    if (unlocked) {
        return;
    }

    unlocked = true;

    stopCamera();

    gate?.classList.add('hidden');
    authPanel?.classList.remove('hidden');

    const emailInput = document.getElementById('email');

    if (emailInput) {
        emailInput.focus();
    }

    const name = lastTrustedProfile?.name ?? 'utente fidato';

    showToast(`Volto riconosciuto: ${name}. Ora completa il login.`, 'success');
}

function resetTrustedState() {
    trustedSince = null;
    lastTrustedProfile = null;
    setTimer('Mantieni il volto visibile per 2 secondi.');
}

async function recognizeLoop() {
    if (!video || !stream || !modelsLoaded || unlocked) {
        return;
    }

    try {
        const result = await faceapi
            .detectSingleFace(video, getFaceDetectorOptions())
            .withFaceLandmarks()
            .withFaceDescriptor();

        if (!result) {
            clearCanvas();
            resetTrustedState();
            setStatus('Nessun volto rilevato.', 'warning');
            animationFrameId = requestAnimationFrame(recognizeLoop);
            return;
        }

        drawFaceBox(result);

        const now = performance.now();

        if (now - lastVerifyAt < 500) {
            animationFrameId = requestAnimationFrame(recognizeLoop);
            return;
        }

        lastVerifyAt = now;

        const verification = await verifyFace(result.descriptor);

        if (!verification.trusted) {
            resetTrustedState();
            setStatus(verification.message ?? 'Volto non autorizzato.', 'error');
            animationFrameId = requestAnimationFrame(recognizeLoop);
            return;
        }

        lastTrustedProfile = verification.profile;

        if (!trustedSince) {
            trustedSince = now;
        }

        const trustedForMs = now - trustedSince;
        const remainingMs = Math.max(0, TRUSTED_CONFIRM_MS - trustedForMs);
        const remainingSeconds = (remainingMs / 1000).toFixed(1);

        setStatus(`${verification.profile.name} riconosciuto. Conferma in corso...`, 'success');
        setTimer(`Sblocco login tra ${remainingSeconds}s`);

        if (trustedForMs >= TRUSTED_CONFIRM_MS) {
            unlockLogin();
            return;
        }

        animationFrameId = requestAnimationFrame(recognizeLoop);

    } catch (error) {
        console.error(error);

        resetTrustedState();
        setStatus('Errore durante il riconoscimento facciale.', 'error');
        retryButton?.classList.remove('hidden');
    }
}

async function startCamera() {
    if (!video || !gate || !authPanel) {
        return;
    }

    try {
        retryButton?.classList.add('hidden');
        authPanel.classList.add('hidden');
        gate.classList.remove('hidden');

        await loadModels();

        setStatus('Richiedo accesso alla webcam...', 'info');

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

        resetTrustedState();
        setStatus('Guarda la webcam per accedere.', 'info');

        animationFrameId = requestAnimationFrame(recognizeLoop);

    } catch (error) {
        console.error(error);

        setStatus('Webcam non disponibile o permesso negato.', 'error');
        setTimer('Puoi riprovare oppure controllare i permessi del browser.');
        retryButton?.classList.remove('hidden');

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
}

retryButton?.addEventListener('click', startCamera);

startCamera();