@php
    $links = [
        ['label' => __('Home'), 'route' => 'dashboard', 'pattern' => 'dashboard', 'icon' => 'home'],
        ['label' => __('Change Wi-Fi'), 'route' => 'wifi.settings', 'pattern' => 'wifi.settings*', 'icon' => 'wifi'],
        ['label' => __('Previous changes'), 'route' => 'wifi.requests.history', 'pattern' => 'wifi.requests.*', 'icon' => 'clock'],
        ['label' => __('My account'), 'route' => 'account.show', 'pattern' => 'account.*', 'icon' => 'user'],
    ];
@endphp

<nav class="hidden lg:block" aria-label="{{ __('Main navigation') }}">
    <ul class="menu menu-horizontal gap-1 px-1">
        @foreach ($links as $link)
            <li>
                <a
                    href="{{ route($link['route']) }}"
                    @class(['menu-active' => request()->routeIs($link['pattern'])])
                    @if (request()->routeIs($link['pattern'])) aria-current="page" @endif
                >
                    <x-icon :name="$link['icon']" class="h-4 w-4" />
                    {{ $link['label'] }}
                </a>
            </li>
        @endforeach
    </ul>
</nav>
