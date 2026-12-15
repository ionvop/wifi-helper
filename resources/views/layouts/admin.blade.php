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
        <div class="flex min-h-screen flex-col">
            <header class="border-b border-base-300 bg-base-100 shadow-sm">
                <div class="mx-auto flex w-full max-w-7xl flex-wrap items-center gap-3 px-4 py-3 sm:px-6">
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 text-base font-semibold tracking-tight">
                        <x-icon name="wifi" class="h-5 w-5 text-primary" />
                        <span>{{ config('app.name', 'Wi-Fi Helper') }}</span>
                        <span class="badge badge-primary badge-soft badge-sm">{{ __('Admin') }}</span>
                    </a>

                    <div class="ml-auto flex items-center gap-2">
                        <span class="hidden text-sm text-base-content/60 sm:inline">{{ auth()->user()?->name }}</span>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="btn btn-ghost btn-sm gap-2">
                                <x-icon name="logout" class="h-4 w-4" />
                                <span class="hidden sm:inline">{{ __('Sign out') }}</span>
                            </button>
                        </form>
                    </div>

                    <div class="w-full lg:w-auto">
                        <x-admin-nav />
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
    </body>
</html>
