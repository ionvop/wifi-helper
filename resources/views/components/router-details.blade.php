@props(['router', 'ssid', 'ssidUnavailable'])

@php
    $statusLabel = match ($router->status) {
        \App\Enums\RouterStatus::Online => __('Online'),
        \App\Enums\RouterStatus::Offline => __('Offline'),
        \App\Enums\RouterStatus::Unknown => __('Unknown'),
    };
@endphp

<dl class="grid gap-4 text-sm sm:grid-cols-2">
    <div>
        <dt class="text-base-content/60">{{ __('Manufacturer') }}</dt>
        <dd class="mt-1 font-medium">{{ $router->manufacturer ?? '—' }}</dd>
    </div>
    <div>
        <dt class="text-base-content/60">{{ __('Model') }}</dt>
        <dd class="mt-1 font-medium">{{ $router->model ?? '—' }}</dd>
    </div>
    <div>
        <dt class="text-base-content/60">{{ __('Serial number') }}</dt>
        <dd class="mt-1 font-medium">{{ $router->serial_number ?? '—' }}</dd>
    </div>
    <div>
        <dt class="text-base-content/60">{{ __('MAC address') }}</dt>
        <dd class="mt-1 font-medium">{{ $router->mac_address ?? '—' }}</dd>
    </div>
    <div>
        <dt class="text-base-content/60">{{ __('Firmware version') }}</dt>
        <dd class="mt-1 font-medium">{{ $router->firmware_version ?? '—' }}</dd>
    </div>
    <div>
        <dt class="text-base-content/60">{{ __('Connection status') }}</dt>
        <dd class="mt-1 font-medium">{{ $statusLabel }}</dd>
    </div>
    <div>
        <dt class="text-base-content/60">{{ __('Current Wi-Fi name') }}</dt>
        <dd class="mt-1 font-medium">
            @if ($ssid !== null)
                {{ $ssid }}
            @else
                <span class="text-warning">{{ $ssidUnavailable ?? __('The current Wi-Fi name is not available right now.') }}</span>
            @endif
        </dd>
    </div>
</dl>

{{ $slot }}
