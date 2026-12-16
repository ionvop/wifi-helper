@extends('layouts.app')

@section('title', __('PWA install guide').' - '.config('app.name', 'Wi-Fi Helper'))

@section('content')
    <div class="flex flex-col gap-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">{{ __('Install Wi-Fi Helper') }}</h1>
            <p class="mt-2 text-base text-base-content/70">
                {{ __('Add Wi-Fi Helper to your home screen or desktop for quick access.') }}
            </p>
        </div>

        <section class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body gap-4">
                <h2 class="card-title">{{ __('Android (Chrome)') }}</h2>
                <ol class="list-decimal space-y-2 pl-5 text-sm text-base-content/80">
                    <li>{{ __('Open this site in Chrome.') }}</li>
                    <li>{{ __('If an install prompt appears, tap Install app.') }}</li>
                    <li>{{ __('Otherwise open the Chrome menu and choose Install app or Add to Home screen.') }}</li>
                    <li>{{ __('Confirm and launch the app from your home screen.') }}</li>
                </ol>
            </div>
        </section>

        <section class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body gap-4">
                <h2 class="card-title">{{ __('iPhone and iPad (Safari)') }}</h2>
                <ol class="list-decimal space-y-2 pl-5 text-sm text-base-content/80">
                    <li>{{ __('Open this site in Safari.') }}</li>
                    <li>{{ __('Tap the Share button.') }}</li>
                    <li>{{ __('Scroll down and tap Add to Home Screen.') }}</li>
                    <li>{{ __('Confirm the name and tap Add.') }}</li>
                </ol>
            </div>
        </section>

        <section class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body gap-4">
                <h2 class="card-title">{{ __('Desktop') }}</h2>
                <ul class="list-disc space-y-2 pl-5 text-sm text-base-content/80">
                    <li>{{ __('Chrome or Edge: open the browser menu and choose Install app.') }}</li>
                    <li>{{ __('Safari on macOS: choose File, then Add to Dock when available.') }}</li>
                    <li>{{ __('If no install option appears, your browser or connection does not support installation. Installation requires HTTPS.') }}</li>
                </ul>
            </div>
        </section>

        <div class="flex flex-wrap gap-3">
            <a href="{{ route('dashboard') }}" class="btn btn-primary gap-2">
                <x-icon name="home" class="h-4 w-4" />
                {{ __('Back to home') }}
            </a>
            <a href="{{ route('account.show') }}" class="btn btn-ghost gap-2">
                <x-icon name="user" class="h-4 w-4" />
                {{ __('My account') }}
            </a>
        </div>
    </div>
@endsection
