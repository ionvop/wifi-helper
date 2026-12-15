<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="theme-color" content="#0f172a">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">
        <meta name="apple-mobile-web-app-title" content="Wi-Fi Helper">

        <link rel="manifest" href="/manifest.json">
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">

        <title>@yield('title', config('app.name', 'Wi-Fi Helper'))</title>

        @fonts
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-screen bg-base-200 text-base-content antialiased">
        <div class="flex min-h-screen flex-col">
            <header class="sticky top-0 z-10 border-b border-base-300 bg-base-100/90 shadow-sm backdrop-blur-md">
                <div class="navbar mx-auto w-full max-w-5xl px-4 py-2 sm:px-6">
                    <div class="navbar-start">
                        <a href="{{ route('home') }}" class="flex items-center gap-2 text-base font-semibold tracking-tight">
                            <x-icon name="wifi" class="h-5 w-5 text-primary" />
                            <span>{{ config('app.name', 'Wi-Fi Helper') }}</span>
                        </a>
                    </div>

                    @auth
                        <div class="navbar-center">
                            <x-nav />
                        </div>

                        <div class="navbar-end">
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="btn btn-ghost btn-sm gap-2">
                                    <x-icon name="logout" class="h-4 w-4" />
                                    <span class="hidden sm:inline">{{ __('Sign out') }}</span>
                                </button>
                            </form>
                        </div>
                    @endauth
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

            <main class="mx-auto flex w-full max-w-3xl flex-1 flex-col px-4 py-6 pb-28 sm:px-6 sm:py-8 lg:pb-10">
                @yield('content')
            </main>

            @auth
                <x-dock />
            @endauth
        </div>

        <x-pwa-install-prompt />

        @livewireScripts
    </body>
</html>
