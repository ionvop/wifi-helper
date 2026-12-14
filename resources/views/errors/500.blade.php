<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0f172a">
        <title>{{ __('Something went wrong') }} - {{ config('app.name', 'Laravel') }}</title>
        @fonts
        @vite(['resources/css/app.css'])
    </head>
    <body class="min-h-screen bg-base-200 text-base-content antialiased">
        <main class="grid min-h-screen place-items-center p-6">
            <section class="card w-full max-w-md border border-base-300 bg-base-100 shadow-sm">
                <div class="card-body">
                    <h1 class="card-title">{{ __('Something went wrong') }}</h1>
                    <p class="text-sm text-base-content/60">{{ __('We could not complete your request.') }}</p>
                    <p class="text-sm text-base-content/60">{{ __('Please try again. If the problem continues, contact your ISP.') }}</p>
                    <a href="{{ route('home') }}" class="btn btn-primary mt-4">{{ __('Return home') }}</a>
                </div>
            </section>
        </main>
    </body>
</html>
