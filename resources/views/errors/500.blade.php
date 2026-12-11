<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#0f172a">
        <title>{{ __('Something went wrong') }} - {{ config('app.name', 'Laravel') }}</title>
        <style>
            :root { color-scheme: light dark; }
            * { box-sizing: border-box; }
            body {
                margin: 0;
                min-height: 100vh;
                display: grid;
                place-items: center;
                padding: 1.5rem;
                background: #ffffff;
                color: #0f172a;
                font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif;
                line-height: 1.5;
            }
            main {
                width: min(100%, 32rem);
                padding: 2rem;
                border: 1px solid #e2e8f0;
                border-radius: 0.75rem;
                background: #f8fafc;
                box-shadow: 0 1px 2px rgb(15 23 42 / 0.05);
            }
            h1 { margin: 0; font-size: 1.5rem; }
            p { margin: 0.75rem 0 0; color: #475569; }
            a {
                display: inline-block;
                margin-top: 1.5rem;
                border-radius: 0.375rem;
                padding: 0.625rem 1rem;
                background: #0f172a;
                color: #ffffff;
                font-weight: 600;
                text-decoration: none;
            }
            a:focus-visible { outline: 2px solid #0f172a; outline-offset: 2px; }
            @media (prefers-color-scheme: dark) {
                body { background: #020617; color: #f8fafc; }
                main { border-color: #1e293b; background: #0f172a; }
                p { color: #cbd5e1; }
                a { background: #f8fafc; color: #0f172a; }
                a:focus-visible { outline-color: #f8fafc; }
            }
        </style>
    </head>
    <body>
        <main>
            <h1>{{ __('Something went wrong') }}</h1>
            <p>{{ __('We could not complete your request.') }}</p>
            <p>{{ __('Please try again. If the problem continues, contact your ISP.') }}</p>
            <a href="{{ route('home') }}">{{ __('Return home') }}</a>
        </main>
    </body>
</html>
