@extends('layouts.app')

@section('title', __('About your router').' - '.config('app.name', 'Wi-Fi Helper'))

@section('content')
    <div class="flex flex-col gap-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">{{ __('About your router') }}</h1>
            <p class="mt-2 text-base text-base-content/70">{{ __('This is the equipment that provides your Wi-Fi.') }}</p>
        </div>

        <section class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body gap-4">
                <h2 class="card-title">{{ __('Your router') }}</h2>
                <x-router-details :router="$router" :ssid="$ssid" :ssid-unavailable="$ssidUnavailable" />
            </div>
        </section>

        <x-request-summary :request="$latestRequest">
            <a href="{{ route('wifi.requests.status') }}" class="btn btn-outline btn-sm mt-4">
                {{ __('See what happened') }}
            </a>
        </x-request-summary>

        <a href="{{ route('dashboard') }}" class="btn btn-ghost gap-2 self-start">
            <x-icon name="arrow-left" class="h-4 w-4" />
            {{ __('Back to home') }}
        </a>
    </div>
@endsection
