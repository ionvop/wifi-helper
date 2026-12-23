@php
    $links = [
        ['label' => __('Dashboard'), 'route' => 'admin.dashboard', 'pattern' => 'admin.dashboard', 'icon' => 'home'],
        ['label' => __('Customers'), 'route' => 'admin.customers.index', 'pattern' => 'admin.customers.*', 'icon' => 'users'],
        ['label' => __('Routers'), 'route' => 'admin.routers.index', 'pattern' => 'admin.routers.*', 'icon' => 'server'],
        ['label' => __('Parameter mappings'), 'route' => 'admin.mappings.index', 'pattern' => 'admin.mappings.*', 'icon' => 'sliders'],
        ['label' => __('Requests'), 'route' => 'admin.requests.index', 'pattern' => 'admin.requests.*', 'icon' => 'clock'],
        ['label' => __('Audit log'), 'route' => 'admin.audit-logs.index', 'pattern' => 'admin.audit-logs.*', 'icon' => 'document'],
    ];
@endphp

<nav aria-label="{{ __('Administration') }}">
    <ul class="menu w-full gap-1 px-2">
        @foreach ($links as $link)
            <li>
                <a
                    href="{{ route($link['route']) }}"
                    data-tip="{{ $link['label'] }}"
                    @class([
                        'flex items-center gap-3 is-drawer-close:justify-center is-drawer-close:tooltip is-drawer-close:tooltip-right',
                        'menu-active' => request()->routeIs($link['pattern']),
                    ])
                    @if (request()->routeIs($link['pattern'])) aria-current="page" @endif
                >
                    <x-icon :name="$link['icon']" class="h-5 w-5 shrink-0" />
                    <span class="is-drawer-close:hidden">{{ $link['label'] }}</span>
                </a>
            </li>
        @endforeach
    </ul>
</nav>
