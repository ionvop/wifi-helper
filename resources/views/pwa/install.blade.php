@extends('layouts.app')

@section('title', __('PWA installation guide').' - '.config('app.name', 'Laravel'))

@section('content')
    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6">
        <div class="rounded-xl border border-slate-200 bg-white p-8 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h1 class="text-2xl font-semibold tracking-tight">{{ __('PWA installation guide') }}</h1>
            <p class="mt-3 text-sm text-slate-600 dark:text-slate-400">
                {{ __('Install ISP Wi-Fi Helper on your device for quick access. Installation is available on supported browsers over HTTPS or on localhost.') }}
            </p>
        </div>

        <section class="rounded-xl border border-slate-200 bg-white p-8 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-lg font-semibold">{{ __('Android and Chrome') }}</h2>
            <ol class="mt-4 list-decimal space-y-2 pl-5 text-sm text-slate-600 dark:text-slate-400">
                <li>{{ __('Open this site in Chrome on your Android device.') }}</li>
                <li>{{ __('If an install prompt appears, tap “Install app”.') }}</li>
                <li>{{ __('Otherwise, open the Chrome menu, then tap “Install app” or “Add to Home screen”.') }}</li>
                <li>{{ __('Confirm the prompt and open the app from your home screen.') }}</li>
            </ol>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-8 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-lg font-semibold">{{ __('iPhone and iPad (Safari)') }}</h2>
            <ol class="mt-4 list-decimal space-y-2 pl-5 text-sm text-slate-600 dark:text-slate-400">
                <li>{{ __('Open this site in Safari on your iPhone or iPad.') }}</li>
                <li>{{ __('Tap the Share button.') }}</li>
                <li>{{ __('Scroll down and tap “Add to Home Screen”.') }}</li>
                <li>{{ __('Confirm the name and tap “Add”.') }}</li>
            </ol>
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-8 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-lg font-semibold">{{ __('Desktop browsers') }}</h2>
            <ul class="mt-4 list-disc space-y-2 pl-5 text-sm text-slate-600 dark:text-slate-400">
                <li>{{ __('Chrome and Edge: open the browser menu, then choose “Install app” or “Cast, save, and share” → “Install page as app”.') }}</li>
                <li>{{ __('Safari on macOS: use File → “Add to Dock” when the option is available.') }}</li>
                <li>{{ __('If no install option appears, your browser or site context does not support installation yet.') }}</li>
            </ul>
        </section>

        <p class="text-sm">
            <a href="{{ route('dashboard') }}" class="font-medium text-slate-900 underline dark:text-slate-100">{{ __('Back to dashboard') }}</a>
        </p>
    </div>
@endsection
