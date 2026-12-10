@php
    $links = [
        ['label' => __('Dashboard'), 'route' => 'dashboard', 'pattern' => 'dashboard'],
        ['label' => __('Wi-Fi settings'), 'route' => 'wifi.settings', 'pattern' => 'wifi.settings'],
        ['label' => __('Request status'), 'route' => 'wifi.requests.status', 'pattern' => 'wifi.requests.status'],
        ['label' => __('History'), 'route' => 'wifi.requests.history', 'pattern' => 'wifi.requests.history'],
        ['label' => __('Account'), 'route' => 'account.show', 'pattern' => 'account.show'],
        ['label' => __('PWA install guide'), 'route' => 'pwa.install', 'pattern' => 'pwa.install'],
    ];
@endphp

<nav class="flex flex-wrap items-center gap-x-1 gap-y-2" aria-label="{{ __('Main navigation') }}">
    @foreach ($links as $link)
        <a
            href="{{ route($link['route']) }}"
            @class([
                'rounded-md px-3 py-2 text-sm font-medium transition-colors focus:outline-none focus:ring-2 focus:ring-slate-500',
                'bg-slate-900 text-white dark:bg-slate-100 dark:text-slate-900' => request()->routeIs($link['pattern']),
                'text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800' => ! request()->routeIs($link['pattern']),
            ])
            @if (request()->routeIs($link['pattern'])) aria-current="page" @endif
        >
            {{ $link['label'] }}
        </a>
    @endforeach
</nav>
