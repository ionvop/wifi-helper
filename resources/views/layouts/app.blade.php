<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $title ?? config('app.name', 'Laravel') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-screen bg-slate-50 text-slate-900 antialiased dark:bg-slate-950 dark:text-slate-100">
        <div class="flex min-h-screen flex-col">
            <header class="border-b border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900">
                <div class="mx-auto flex w-full max-w-6xl flex-col gap-4 px-6 py-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex items-center justify-between gap-4">
                        <a href="{{ route('home') }}" class="text-base font-semibold tracking-tight">
                            {{ config('app.name', 'Laravel') }}
                        </a>

                        @auth
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="rounded-md px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-slate-500 dark:text-slate-200 dark:hover:bg-slate-800">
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

            <main class="mx-auto flex w-full max-w-6xl flex-1 flex-col px-6 py-10">
                @yield('content')
            </main>
        </div>
    </body>
</html>
