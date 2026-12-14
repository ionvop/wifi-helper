<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0f172a">
        <title>{{ __('Offline') }} - {{ config('app.name', 'Laravel') }}</title>
        @fonts
        @vite(['resources/css/app.css'])
    </head>
    <body class="min-h-screen bg-base-200 text-base-content antialiased">
        <main class="grid min-h-screen place-items-center p-6">
            <section class="card w-full max-w-md border border-base-300 bg-base-100 shadow-sm">
                <div class="card-body">
                    <h1 class="card-title">{{ __('You are offline') }}</h1>
                    <p class="text-sm text-base-content/60">{{ __('ISP Wi-Fi Helper cannot reach the internet right now. Wi-Fi changes cannot be submitted while offline.') }}</p>
                    <p class="text-sm text-base-content/60">{{ __('Reconnect to the internet, then try again.') }}</p>
                    <button type="button" class="btn btn-primary mt-4" onclick="window.location.reload()">{{ __('Try again') }}</button>
                </div>
            </section>
        </main>
    </body>
</html>
