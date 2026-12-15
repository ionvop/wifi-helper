@php
    $links = [
        ['label' => __('Dashboard'), 'route' => 'admin.dashboard', 'pattern' => 'admin.dashboard'],
        ['label' => __('Customers'), 'route' => 'admin.customers.index', 'pattern' => 'admin.customers.*'],
        ['label' => __('Routers'), 'route' => 'admin.routers.index', 'pattern' => 'admin.routers.*'],
        ['label' => __('Parameter mappings'), 'route' => 'admin.mappings.index', 'pattern' => 'admin.mappings.*'],
        ['label' => __('Requests'), 'route' => 'admin.requests.index', 'pattern' => 'admin.requests.*'],
        ['label' => __('Audit log'), 'route' => 'admin.audit-logs.index', 'pattern' => 'admin.audit-logs.*'],
    ];
@endphp

<nav aria-label="{{ __('Administration') }}">
    <ul class="menu menu-horizontal w-full gap-1 overflow-x-auto px-0 lg:justify-end">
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
