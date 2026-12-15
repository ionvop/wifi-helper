const OFFLINE_MESSAGE = 'You are offline. Wi-Fi changes cannot be submitted until the connection returns.';
const INSTALL_PROMPT_STORAGE_KEY = 'pwa-install-prompt-dismissed';
const MOBILE_VIEW_QUERY = '(max-width: 1023px)';

function dispatchPwaEvent(name, detail = {}) {
    window.dispatchEvent(new CustomEvent(name, { detail }));
}

let deferredInstallPrompt = null;

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    deferredInstallPrompt = event;
    dispatchPwaEvent('pwa:install-available');
});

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

function isMobileView() {
    return window.matchMedia(MOBILE_VIEW_QUERY).matches;
}

function isRunningAsInstalledApp() {
    return window.matchMedia('(display-mode: standalone)').matches
        || window.navigator.standalone === true;
}

function hasDismissedInstallPrompt() {
    try {
        return sessionStorage.getItem(INSTALL_PROMPT_STORAGE_KEY) === '1';
    } catch {
        return false;
    }
}

function rememberInstallPromptDismissed() {
    try {
        sessionStorage.setItem(INSTALL_PROMPT_STORAGE_KEY, '1');
    } catch {
        // Ignore storage failures (e.g. private browsing).
    }
}

function canShowInstallPrompt() {
    return isMobileView()
        && ! isRunningAsInstalledApp()
        && ! hasDismissedInstallPrompt()
        && deferredInstallPrompt !== null;
}

function initializeInstallPrompt() {
    const modal = document.querySelector('[data-pwa-install-modal]');

    if (! modal) {
        return;
    }

    const installButton = modal.querySelector('[data-pwa-install-button]');

    const showPromptIfEligible = () => {
        if (canShowInstallPrompt() && ! modal.open) {
            modal.showModal();
        }
    };

    modal.addEventListener('close', rememberInstallPromptDismissed);

    installButton?.addEventListener('click', async () => {
        if (! deferredInstallPrompt) {
            return;
        }

        const promptEvent = deferredInstallPrompt;
        deferredInstallPrompt = null;

        try {
            promptEvent.prompt();
            await promptEvent.userChoice;
        } finally {
            modal.close();
        }
    });

    window.addEventListener('pwa:install-available', showPromptIfEligible);
    window.addEventListener('appinstalled', () => {
        deferredInstallPrompt = null;
        rememberInstallPromptDismissed();
        modal.close();
    });

    showPromptIfEligible();
}

initializeConnectivityIndicator();
initializeOfflineSubmissionGuard();
initializeOfflineWarning();
initializeUpdatePrompt();
initializeInstallPrompt();
registerServiceWorker();
