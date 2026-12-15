@php
    $links = [
        ['label' => __('Home'), 'route' => 'dashboard', 'pattern' => 'dashboard', 'icon' => 'home'],
        ['label' => __('Change Wi-Fi'), 'route' => 'wifi.settings', 'pattern' => 'wifi.settings*', 'icon' => 'wifi'],
        ['label' => __('Previous changes'), 'route' => 'wifi.requests.history', 'pattern' => 'wifi.requests.*', 'icon' => 'clock'],
        ['label' => __('My account'), 'route' => 'account.show', 'pattern' => 'account.*', 'icon' => 'user'],
    ];
@endphp

<nav class="dock dock-sm lg:hidden" aria-label="{{ __('Main navigation') }}">
    @foreach ($links as $link)
        <a
            href="{{ route($link['route']) }}"
            @class(['dock-active' => request()->routeIs($link['pattern'])])
            @if (request()->routeIs($link['pattern'])) aria-current="page" @endif
        >
            <x-icon :name="$link['icon']" class="h-5 w-5" />
            <span class="dock-label">{{ $link['label'] }}</span>
        </a>
    @endforeach
</nav>
