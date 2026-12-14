@extends('layouts.app')

@section('title', __('PWA installation guide').' - '.config('app.name', 'Laravel'))

@section('content')
    <div class="mx-auto flex w-full max-w-3xl flex-col gap-6">
        <div class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body">
                <h1 class="text-2xl font-semibold tracking-tight">{{ __('PWA installation guide') }}</h1>
                <p class="mt-3 text-sm text-base-content/60">
                    {{ __('Install ISP Wi-Fi Helper on your device for quick access. Installation is available on supported browsers over HTTPS or on localhost.') }}
                </p>
            </div>
        </div>

        <section class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body">
                <h2 class="card-title">{{ __('Android and Chrome') }}</h2>
                <ol class="mt-2 list-decimal space-y-2 pl-5 text-sm text-base-content/60">
                    <li>{{ __('Open this site in Chrome on your Android device.') }}</li>
                    <li>{{ __('If an install prompt appears, tap “Install app”.') }}</li>
                    <li>{{ __('Otherwise, open the Chrome menu, then tap “Install app” or “Add to Home screen”.') }}</li>
                    <li>{{ __('Confirm the prompt and open the app from your home screen.') }}</li>
                </ol>
            </div>
        </section>

        <section class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body">
                <h2 class="card-title">{{ __('iPhone and iPad (Safari)') }}</h2>
                <ol class="mt-2 list-decimal space-y-2 pl-5 text-sm text-base-content/60">
                    <li>{{ __('Open this site in Safari on your iPhone or iPad.') }}</li>
                    <li>{{ __('Tap the Share button.') }}</li>
                    <li>{{ __('Scroll down and tap “Add to Home Screen”.') }}</li>
                    <li>{{ __('Confirm the name and tap “Add”.') }}</li>
                </ol>
            </div>
        </section>

        <section class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body">
                <h2 class="card-title">{{ __('Desktop browsers') }}</h2>
                <ul class="mt-2 list-disc space-y-2 pl-5 text-sm text-base-content/60">
                    <li>{{ __('Chrome and Edge: open the browser menu, then choose “Install app” or “Cast, save, and share” → “Install page as app”.') }}</li>
                    <li>{{ __('Safari on macOS: use File → “Add to Dock” when the option is available.') }}</li>
                    <li>{{ __('If no install option appears, your browser or site context does not support installation yet.') }}</li>
                </ul>
            </div>
        </section>

        <p class="text-sm">
            <a href="{{ route('dashboard') }}" class="link link-primary font-medium">{{ __('Back to dashboard') }}</a>
        </p>
    </div>
@endsection
