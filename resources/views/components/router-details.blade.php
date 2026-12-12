@props(['router', 'ssid', 'ssidUnavailable'])

@php
    $statusLabel = match ($router->status) {
        \App\Enums\RouterStatus::Online => __('Online'),
        \App\Enums\RouterStatus::Offline => __('Offline'),
        \App\Enums\RouterStatus::Unknown => __('Unknown'),
    };
@endphp

<section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 class="text-lg font-semibold">{{ __('Router') }}</h2>
        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-700 dark:bg-slate-800 dark:text-slate-200">
            {{ $statusLabel }}
        </span>
    </div>

    <dl class="mt-4 grid gap-4 sm:grid-cols-2">
        <div>
            <dt class="text-sm text-slate-500 dark:text-slate-400">{{ __('Manufacturer') }}</dt>
            <dd class="mt-1 text-sm font-medium">{{ $router->manufacturer ?? '—' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-slate-500 dark:text-slate-400">{{ __('Model') }}</dt>
            <dd class="mt-1 text-sm font-medium">{{ $router->model ?? '—' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-slate-500 dark:text-slate-400">{{ __('Serial number') }}</dt>
            <dd class="mt-1 text-sm font-medium">{{ $router->serial_number ?? '—' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-slate-500 dark:text-slate-400">{{ __('Firmware version') }}</dt>
            <dd class="mt-1 text-sm font-medium">{{ $router->firmware_version ?? '—' }}</dd>
        </div>
        <div>
            <dt class="text-sm text-slate-500 dark:text-slate-400">{{ __('Live management status') }}</dt>
            <dd class="mt-1 text-sm font-medium">{{ $statusLabel }}</dd>
        </div>
        <div>
            <dt class="text-sm text-slate-500 dark:text-slate-400">{{ __('Current Wi-Fi name (SSID)') }}</dt>
            <dd class="mt-1 text-sm font-medium">
                @if ($ssid !== null)
                    {{ $ssid }}
                @else
                    <span class="text-amber-700 dark:text-amber-300">{{ $ssidUnavailable ?? __('The current Wi-Fi name is not available right now.') }}</span>
                @endif
            </dd>
        </div>
    </dl>

    {{ $slot }}
</section>
