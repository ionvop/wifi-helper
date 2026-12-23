<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="theme-color" content="#0f172a">
        <meta name="robots" content="noindex, nofollow">

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">

        <title>@yield('title', __('Administration').' - '.config('app.name', 'Wi-Fi Helper'))</title>

        @fonts
        @vite(['resources/css/app.css'])
    </head>
    <body class="min-h-screen bg-base-200 text-base-content antialiased">
        <div class="drawer lg:drawer-open">
            <input id="admin-nav-drawer" type="checkbox" class="drawer-toggle" />

            <div class="drawer-content flex min-h-screen flex-col">
                <header class="sticky top-0 z-10 border-b border-base-300 bg-base-100/90 shadow-sm backdrop-blur-md">
                    <div class="navbar min-h-0 px-4 py-2 sm:px-6">
                        <div class="navbar-start gap-2">
                            <label
                                for="admin-nav-drawer"
                                class="btn btn-ghost btn-square btn-sm lg:hidden"
                                aria-label="{{ __('Open navigation') }}"
                            >
                                <x-icon name="menu" class="h-5 w-5" />
                            </label>

                            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 text-base font-semibold tracking-tight lg:hidden">
                                <x-icon name="wifi" class="h-5 w-5 text-primary" />
                                <span>{{ config('app.name', 'Wi-Fi Helper') }}</span>
                            </a>
                        </div>

                        <div class="navbar-end gap-2">
                            <span class="hidden text-sm text-base-content/60 sm:inline">{{ auth()->user()?->name }}</span>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="btn btn-ghost btn-sm gap-2">
                                    <x-icon name="logout" class="h-4 w-4" />
                                    <span class="hidden sm:inline">{{ __('Sign out') }}</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </header>

                <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 sm:py-8">
                    @if (session('status'))
                        <div class="alert alert-success alert-soft mb-4" role="status">
                            <span>{{ session('status') }}</span>
                        </div>
                    @endif

                    @if (session('error'))
                        <div class="alert alert-error alert-soft mb-4" role="alert">
                            <span>{{ session('error') }}</span>
                        </div>
                    @endif

                    @yield('content')
                </main>
            </div>

            <div class="drawer-side z-20 is-drawer-close:overflow-visible">
                <label for="admin-nav-drawer" aria-label="{{ __('Close navigation') }}" class="drawer-overlay"></label>

                <aside class="flex min-h-full flex-col border-r border-base-300 bg-base-100 transition-[width] duration-200 is-drawer-close:w-16 is-drawer-open:w-64">
                    <div class="flex h-16 items-center gap-2 border-b border-base-300 px-3 is-drawer-close:justify-center">
                        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 text-base font-semibold tracking-tight">
                            <x-icon name="wifi" class="h-5 w-5 shrink-0 text-primary" />
                            <span class="is-drawer-close:hidden">{{ config('app.name', 'Wi-Fi Helper') }}</span>
                        </a>
                        <span class="badge badge-primary badge-soft badge-sm is-drawer-close:hidden">{{ __('Admin') }}</span>
                    </div>

                    <div class="flex-1 overflow-y-auto py-2">
                        <x-admin-nav />
                    </div>

                    <div class="border-t border-base-300 p-2">
                        <label
                            for="admin-nav-drawer"
                            class="btn btn-ghost btn-sm w-full justify-start gap-2 is-drawer-close:justify-center is-drawer-close:tooltip is-drawer-close:tooltip-right"
                            data-tip="{{ __('Expand navigation') }}"
                        >
                            <x-icon name="chevron-left" class="h-4 w-4 is-drawer-close:rotate-180" />
                            <span class="is-drawer-close:hidden">{{ __('Collapse navigation') }}</span>
                        </label>
                    </div>
                </aside>
            </div>
        </div>

        <script>
            (() => {
                const toggle = document.getElementById('admin-nav-drawer');
                const desktop = window.matchMedia('(min-width: 1024px)');
                const storageKey = 'admin-nav-collapsed';

                if (! toggle) {
                    return;
                }

                const isCollapsed = () => {
                    try {
                        return localStorage.getItem(storageKey) === '1';
                    } catch {
                        return false;
                    }
                };

                const applyDesktopDefault = () => {
                    if (desktop.matches) {
                        toggle.checked = ! isCollapsed();
                    }
                };

                applyDesktopDefault();

                toggle.addEventListener('change', () => {
                    if (! desktop.matches) {
                        return;
                    }

                    try {
                        localStorage.setItem(storageKey, toggle.checked ? '0' : '1');
                    } catch {
                        // Ignore storage failures (e.g. private browsing).
                    }
                });

                desktop.addEventListener('change', applyDesktopDefault);
            })();
        </script>
    </body>
</html>
