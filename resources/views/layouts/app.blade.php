<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0f172a">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">
        <meta name="apple-mobile-web-app-title" content="Wi-Fi Helper">

        <link rel="manifest" href="/manifest.json">
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        <title>@yield('title', config('app.name', 'Laravel'))</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-screen bg-base-200 text-base-content antialiased">
        <div class="drawer min-h-screen lg:drawer-open">
            @auth
                <input id="main-navigation-drawer" type="checkbox" class="drawer-toggle" />
            @endauth

            <div class="drawer-content flex min-h-screen flex-col">
                <header class="sticky top-0 z-10 border-b border-base-300 bg-base-100/90 shadow-sm backdrop-blur-md">
                    <div class="navbar mx-auto w-full max-w-6xl px-4 py-2 sm:px-6 sm:py-3">
                        <div class="navbar-start gap-2">
                            @auth
                                <label
                                    for="main-navigation-drawer"
                                    class="btn btn-ghost btn-square drawer-button lg:hidden"
                                    aria-label="{{ __('Open navigation') }}"
                                >
                                    <svg
                                        xmlns="http://www.w3.org/2000/svg"
                                        fill="none"
                                        viewBox="0 0 24 24"
                                        stroke="currentColor"
                                        stroke-width="1.5"
                                        class="h-5 w-5"
                                        aria-hidden="true"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5M3.75 17.25h16.5" />
                                    </svg>
                                </label>
                            @endauth

                            <a href="{{ route('home') }}" class="text-base font-semibold tracking-tight">
                                {{ config('app.name', 'Laravel') }}
                            </a>
                        </div>

                        <div class="navbar-end">
                            @auth
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="btn btn-ghost btn-sm">
                                        {{ __('Log out') }}
                                    </button>
                                </form>
                            @endauth
                        </div>
                    </div>
                </header>

                <div
                    data-pwa-offline-warning
                    hidden
                    class="alert alert-warning rounded-none border-0 px-4 py-2 text-center text-sm sm:px-6"
                    role="status"
                >
                    {{ __('You are offline. Wi-Fi changes cannot be submitted until the connection returns.') }}
                </div>

                <div
                    data-pwa-update-banner
                    hidden
                    class="flex flex-wrap items-center justify-center gap-3 rounded-none border-0 bg-base-300 px-4 py-2 text-sm sm:px-6"
                    role="status"
                >
                    <span data-pwa-update-message>{{ __('A new version is available.') }}</span>
                    <button
                        type="button"
                        data-pwa-update-button
                        class="btn btn-primary btn-xs"
                    >
                        {{ __('Update now') }}
                    </button>
                </div>

                <main class="mx-auto flex w-full max-w-6xl flex-1 flex-col px-4 py-6 sm:px-6 sm:py-8 lg:px-8 lg:py-10">
                    @yield('content')
                </main>
            </div>

            @auth
                <div class="drawer-side">
                    <label
                        for="main-navigation-drawer"
                        aria-label="{{ __('Close navigation') }}"
                        class="drawer-overlay"
                    ></label>
                    <x-nav />
                </div>
            @endauth
        </div>
        @livewireScripts
    </body>
</html>
