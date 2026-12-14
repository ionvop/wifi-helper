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

<nav class="flex flex-wrap items-center gap-1" aria-label="{{ __('Main navigation') }}">
    @foreach ($links as $link)
        <a
            href="{{ route($link['route']) }}"
            @class([
                'btn btn-ghost btn-sm',
                'btn-active' => request()->routeIs($link['pattern']),
            ])
            @if (request()->routeIs($link['pattern'])) aria-current="page" @endif
        >
            {{ $link['label'] }}
        </a>
    @endforeach
</nav>
