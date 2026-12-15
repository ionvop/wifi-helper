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

<nav class="h-full" aria-label="{{ __('Main navigation') }}">
    <ul class="menu menu-sm min-h-screen w-64 max-w-[80vw] gap-1 bg-base-100 p-4 lg:menu-md">
        <li class="menu-title">{{ __('Navigation') }}</li>
        @foreach ($links as $link)
            <li>
                <a
                    href="{{ route($link['route']) }}"
                    @class(['menu-active' => request()->routeIs($link['pattern'])])
                    @if (request()->routeIs($link['pattern'])) aria-current="page" @endif
                >
                    {{ $link['label'] }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
