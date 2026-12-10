@props(['wifiChangeRequest'])

<dl class="mt-6 grid gap-4 sm:grid-cols-2">
    <div>
        <dt class="text-sm text-slate-500 dark:text-slate-400">{{ __('Request ID') }}</dt>
        <dd class="mt-1 text-sm font-medium">#{{ $wifiChangeRequest->id }}</dd>
    </div>
    <div>
        <dt class="text-sm text-slate-500 dark:text-slate-400">{{ __('Status') }}</dt>
        <dd class="mt-1 text-sm font-medium" data-status="{{ $wifiChangeRequest->status->value }}">{{ $wifiChangeRequest->status->label() }}</dd>
    </div>
    <div>
        <dt class="text-sm text-slate-500 dark:text-slate-400">{{ __('Submitted') }}</dt>
        <dd class="mt-1 text-sm font-medium">{{ $wifiChangeRequest->submitted_at?->format('Y-m-d H:i') ?? $wifiChangeRequest->created_at?->format('Y-m-d H:i') ?? '—' }}</dd>
    </div>
    <div>
        <dt class="text-sm text-slate-500 dark:text-slate-400">{{ __('Requested Wi-Fi name') }}</dt>
        <dd class="mt-1 text-sm font-medium">{{ $wifiChangeRequest->requested_ssid ?? '—' }}</dd>
    </div>
</dl>

@if ($wifiChangeRequest->error_message !== null)
    <p class="mt-6 rounded-md bg-red-50 p-3 text-sm text-red-800 dark:bg-red-950/50 dark:text-red-200" role="alert">
        {{ $wifiChangeRequest->error_message }}
    </p>
@endif
