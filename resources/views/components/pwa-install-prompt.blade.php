@if (request()->routeIs('dashboard', 'login'))
    <dialog
        id="pwa-install-modal"
        class="modal"
        data-pwa-install-modal
        aria-labelledby="pwa-install-modal-title"
        aria-describedby="pwa-install-modal-description"
    >
        <div class="modal-box">
            <div class="flex items-center gap-3">
                <div class="rounded-full bg-primary/10 p-3 text-primary">
                    <x-icon name="wifi" class="h-6 w-6" />
                </div>
                <h2 id="pwa-install-modal-title" class="text-lg font-semibold">
                    {{ __('Install Wi-Fi Helper') }}
                </h2>
            </div>

            <p id="pwa-install-modal-description" class="py-4 text-sm text-base-content/70">
                {{ __('Add Wi-Fi Helper to your home screen for a faster, app-like experience.') }}
            </p>

            <div class="modal-action">
                <form method="dialog">
                    <button class="btn btn-ghost">{{ __('Not now') }}</button>
                </form>
                <button type="button" class="btn btn-primary" data-pwa-install-button>
                    {{ __('Install app') }}
                </button>
            </div>
        </div>

        <form method="dialog" class="modal-backdrop">
            <button>{{ __('Close') }}</button>
        </form>
    </dialog>
@endif
