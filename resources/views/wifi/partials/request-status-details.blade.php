@props(['wifiChangeRequest'])

<dl class="mt-6 grid gap-4 sm:grid-cols-2">
    <div>
        <dt class="text-sm text-base-content/60">{{ __('Request ID') }}</dt>
        <dd class="mt-1 text-sm font-medium">#{{ $wifiChangeRequest->id }}</dd>
    </div>
    <div>
        <dt class="text-sm text-base-content/60">{{ __('Status') }}</dt>
        <dd class="mt-1 text-sm font-medium" data-status="{{ $wifiChangeRequest->status->value }}"><span class="badge badge-outline">{{ $wifiChangeRequest->status->label() }}</span></dd>
    </div>
    <div>
        <dt class="text-sm text-base-content/60">{{ __('Submitted') }}</dt>
        <dd class="mt-1 text-sm font-medium">{{ $wifiChangeRequest->submitted_at?->format('Y-m-d H:i') ?? $wifiChangeRequest->created_at?->format('Y-m-d H:i') ?? '—' }}</dd>
    </div>
    <div>
        <dt class="text-sm text-base-content/60">{{ __('Requested Wi-Fi name') }}</dt>
        <dd class="mt-1 text-sm font-medium">{{ $wifiChangeRequest->requested_ssid ?? '—' }}</dd>
    </div>
</dl>

@if ($wifiChangeRequest->error_message !== null)
    <p class="alert alert-error mt-6" role="alert">
        {{ $wifiChangeRequest->error_message }}
    </p>
@endif
