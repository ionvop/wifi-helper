<div @if ($wifiChangeRequest?->status?->isActive()) wire:poll.3000ms="refreshStatus" @endif>
    @if ($wifiChangeRequest === null)
        <div class="alert alert-info" role="status">
            <span>{{ __('This change is no longer available.') }}</span>
        </div>
    @else
        @include('wifi.partials.request-status-details', ['wifiChangeRequest' => $wifiChangeRequest])

        @if ($wifiChangeRequest->status->isActive())
            <p class="mt-4 text-center text-sm text-base-content/60" role="status">
                {{ __('This page updates automatically. You can leave it and come back later.') }}
            </p>
        @endif
    @endif
</div>
