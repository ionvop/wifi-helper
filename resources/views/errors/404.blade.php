<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0f172a">
        <title>{{ __('Page not found') }} - {{ config('app.name', 'Wi-Fi Helper') }}</title>
        @fonts
        @vite(['resources/css/app.css'])
    </head>
    <body class="min-h-screen bg-base-200 text-base-content antialiased">
        <main class="grid min-h-screen place-items-center p-6">
            <section class="card w-full max-w-md border border-base-300 bg-base-100 shadow-sm">
                <div class="card-body items-center text-center">
                    <div class="rounded-full bg-info/10 p-3 text-info">
                        <x-icon name="question" class="h-6 w-6" />
                    </div>
                    <h1 class="card-title">{{ __('Page not found') }}</h1>
                    <p class="text-sm text-base-content/70">{{ __("We couldn't find the page you were looking for.") }}</p>
                    <p class="text-sm text-base-content/70">{{ __('Check the address or go back to your home page.') }}</p>
                    <a href="{{ route('home') }}" class="btn btn-primary mt-4">{{ __('Go to home') }}</a>
                </div>
            </section>
        </main>
    </body>
</html>
