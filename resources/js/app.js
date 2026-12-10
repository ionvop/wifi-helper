const OFFLINE_MESSAGE = 'You are offline. Wi-Fi changes cannot be submitted until the connection returns.';

function dispatchPwaEvent(name, detail = {}) {
    window.dispatchEvent(new CustomEvent(name, { detail }));
}

function updateConnectivityState() {
    const isOffline = ! navigator.onLine;
    document.documentElement.dataset.pwaOnline = isOffline ? 'false' : 'true';
    dispatchPwaEvent('pwa:connectivity', { offline: isOffline });
}

function blockOfflineSubmissions(event) {
    if (navigator.onLine) {
        return;
    }

    event.preventDefault();
    dispatchPwaEvent('pwa:offline-submission-blocked');
}

function initializeOfflineSubmissionGuard() {
    document.querySelectorAll('form[data-block-offline]').forEach((form) => {
        const submitButton = form.querySelector('[type="submit"]');

        form.addEventListener('submit', blockOfflineSubmissions);

        if (submitButton) {
            submitButton.disabled = ! navigator.onLine;

            window.addEventListener('pwa:connectivity', (event) => {
                submitButton.disabled = event.detail.offline;
            });
        }
    });
}

function initializeConnectivityIndicator() {
    window.addEventListener('online', updateConnectivityState);
    window.addEventListener('offline', updateConnectivityState);
    updateConnectivityState();
}

async function registerServiceWorker() {
    if (! ('serviceWorker' in navigator)) {
        return;
    }

    try {
        const registration = await navigator.serviceWorker.register('/service-worker.js', { scope: '/' });

        if (registration.waiting) {
            dispatchPwaEvent('pwa:update-available', { registration });
        }

        registration.addEventListener('updatefound', () => {
            const installingWorker = registration.installing;

            if (! installingWorker) {
                return;
            }

            installingWorker.addEventListener('statechange', () => {
                if (installingWorker.state === 'installed' && navigator.serviceWorker.controller) {
                    dispatchPwaEvent('pwa:update-available', { registration });
                }
            });
        });

        navigator.serviceWorker.addEventListener('controllerchange', () => {
            dispatchPwaEvent('pwa:updated');
            window.location.reload();
        });
    } catch (error) {
        console.error('Service worker registration failed:', error);
    }
}

function activateWaitingServiceWorker() {
    const message = document.querySelector('[data-pwa-update-message]');

    if (message) {
        message.textContent = 'Updating...';
    }

    navigator.serviceWorker.controller?.postMessage({ type: 'SKIP_WAITING' });
}

function initializeUpdatePrompt() {
    const banner = document.querySelector('[data-pwa-update-banner]');
    const button = document.querySelector('[data-pwa-update-button]');

    if (! banner || ! button) {
        return;
    }

    button.addEventListener('click', activateWaitingServiceWorker);

    window.addEventListener('pwa:update-available', () => {
        banner.hidden = false;
    });
}

function initializeOfflineWarning() {
    const warning = document.querySelector('[data-pwa-offline-warning]');

    if (! warning) {
        return;
    }

    window.addEventListener('pwa:connectivity', (event) => {
        warning.hidden = ! event.detail.offline;
    });

    window.addEventListener('pwa:offline-submission-blocked', () => {
        warning.textContent = OFFLINE_MESSAGE;
        warning.hidden = false;
    });

    warning.hidden = navigator.onLine;
}

initializeConnectivityIndicator();
initializeOfflineSubmissionGuard();
initializeOfflineWarning();
initializeUpdatePrompt();
registerServiceWorker();
