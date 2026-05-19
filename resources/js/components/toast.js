export function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

function getToastContainer() {
    let container = document.getElementById('toast-container');

    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        container.className = 'fixed right-5 top-5 z-50 flex w-full max-w-sm flex-col gap-3';
        document.body.appendChild(container);
    }

    return container;
}

export function showToast(message, type = 'info') {
    const container = getToastContainer();

    const styles = {
        success: 'border-emerald-500/50 bg-emerald-950/95 text-emerald-100',
        error: 'border-red-500/50 bg-red-950/95 text-red-100',
        warning: 'border-yellow-500/50 bg-yellow-950/95 text-yellow-100',
        info: 'border-sky-500/50 bg-slate-950/95 text-slate-100',
    };

    const icons = {
        success: '✅',
        error: '❌',
        warning: '⚠️',
        info: 'ℹ️',
    };

    const toast = document.createElement('div');

    toast.className = `
        translate-x-4 rounded-2xl border p-4 text-sm shadow-2xl opacity-0
        backdrop-blur transition duration-300 ease-out
        ${styles[type] ?? styles.info}
    `;

    toast.innerHTML = `
        <div class="flex items-start gap-3">
            <span class="text-lg leading-none">${icons[type] ?? icons.info}</span>

            <div class="flex-1">
                <p class="font-semibold">${escapeHtml(message)}</p>
            </div>

            <button
                type="button"
                class="toast-close ml-2 text-lg leading-none opacity-70 transition hover:opacity-100"
            >
                ×
            </button>
        </div>
    `;

    container.appendChild(toast);

    requestAnimationFrame(() => {
        toast.classList.remove('translate-x-4', 'opacity-0');
        toast.classList.add('translate-x-0', 'opacity-100');
    });

    const removeToast = () => {
        toast.classList.add('translate-x-4', 'opacity-0');

        setTimeout(() => {
            toast.remove();
        }, 300);
    };

    toast.querySelector('.toast-close')?.addEventListener('click', removeToast);

    setTimeout(removeToast, 4000);
}