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
        <div class="flex min-h-screen flex-col">
            <header class="border-b border-base-300 bg-base-100">
                <div class="mx-auto flex w-full max-w-6xl flex-col gap-4 px-6 py-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex items-center justify-between gap-4">
                        <a href="{{ route('home') }}" class="text-base font-semibold tracking-tight">
                            {{ config('app.name', 'Laravel') }}
                        </a>

                        @auth
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="btn btn-ghost btn-sm">
                                    {{ __('Log out') }}
                                </button>
                            </form>
                        @endauth
                    </div>

                    @auth
                        <x-nav />
                    @endauth
                </div>
            </header>

            <div
                data-pwa-offline-warning
                hidden
                class="alert alert-warning rounded-none border-0 px-6 py-2 text-center text-sm"
                role="status"
            >
                {{ __('You are offline. Wi-Fi changes cannot be submitted until the connection returns.') }}
            </div>

            <div
                data-pwa-update-banner
                hidden
                class="flex flex-wrap items-center justify-center gap-3 rounded-none border-0 bg-base-300 px-6 py-2 text-sm"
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

            <main class="mx-auto flex w-full max-w-6xl flex-1 flex-col px-6 py-10">
                @yield('content')
            </main>
        </div>
        @livewireScripts
    </body>
</html>
