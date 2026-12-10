<div @if ($wifiChangeRequest?->status?->isActive()) wire:poll.3000ms="refreshStatus" @endif>
    @if ($wifiChangeRequest === null)
        <p class="mt-6 text-sm text-slate-600 dark:text-slate-400" role="status">
            {{ __('This request is no longer available.') }}
        </p>
    @else
        @include('wifi.partials.request-status-details', ['wifiChangeRequest' => $wifiChangeRequest])

        @if ($wifiChangeRequest->status->isActive())
            <p class="mt-4 text-sm text-slate-600 dark:text-slate-400" role="status">
                {{ __('We are checking for updates automatically.') }}
            </p>
        @endif
    @endif
</div>
