<div @if ($wifiChangeRequest?->status?->isActive()) wire:poll.3000ms="refreshStatus" @endif>
    @if ($wifiChangeRequest === null)
        <p class="alert alert-info mt-6" role="status">
            {{ __('This request is no longer available.') }}
        </p>
    @else
        @include('wifi.partials.request-status-details', ['wifiChangeRequest' => $wifiChangeRequest])

        @if ($wifiChangeRequest->status->isActive())
            <p class="mt-4 text-sm text-base-content/60" role="status">
                {{ __('We are checking for updates automatically.') }}
            </p>
        @endif
    @endif
</div>
