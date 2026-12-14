@props(['router', 'ssid', 'ssidUnavailable'])

@php
    $statusLabel = match ($router->status) {
        \App\Enums\RouterStatus::Online => __('Online'),
        \App\Enums\RouterStatus::Offline => __('Offline'),
        \App\Enums\RouterStatus::Unknown => __('Unknown'),
    };
@endphp

<section class="card border border-base-300 bg-base-100 shadow-sm">
    <div class="card-body">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="card-title">{{ __('Router') }}</h2>
            <span class="badge badge-outline">{{ $statusLabel }}</span>
        </div>

        <dl class="mt-2 grid gap-4 sm:grid-cols-2">
            <div>
                <dt class="text-sm text-base-content/60">{{ __('Manufacturer') }}</dt>
                <dd class="mt-1 text-sm font-medium">{{ $router->manufacturer ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-base-content/60">{{ __('Model') }}</dt>
                <dd class="mt-1 text-sm font-medium">{{ $router->model ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-base-content/60">{{ __('Serial number') }}</dt>
                <dd class="mt-1 text-sm font-medium">{{ $router->serial_number ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-base-content/60">{{ __('Firmware version') }}</dt>
                <dd class="mt-1 text-sm font-medium">{{ $router->firmware_version ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-base-content/60">{{ __('Live management status') }}</dt>
                <dd class="mt-1 text-sm font-medium">{{ $statusLabel }}</dd>
            </div>
            <div>
                <dt class="text-sm text-base-content/60">{{ __('Current Wi-Fi name (SSID)') }}</dt>
                <dd class="mt-1 text-sm font-medium">
                    @if ($ssid !== null)
                        {{ $ssid }}
                    @else
                        <span class="text-warning">{{ $ssidUnavailable ?? __('The current Wi-Fi name is not available right now.') }}</span>
                    @endif
                </dd>
            </div>
        </dl>

        {{ $slot }}
    </div>
</section>
