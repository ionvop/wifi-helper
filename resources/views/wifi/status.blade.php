@extends('layouts.app')

@section('title', __('Wi-Fi update').' - '.config('app.name', 'Wi-Fi Helper'))

@section('content')
    <div class="flex flex-col gap-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">{{ __('Wi-Fi update') }}</h1>
            <p class="mt-2 text-base text-base-content/70">{{ __("Here's what's happening with your Wi-Fi change.") }}</p>
        </div>

        @if (session('status'))
            <div class="alert alert-info alert-soft" role="status">
                <x-icon name="check" class="h-5 w-5" />
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if ($wifiChangeRequest === null)
            <section class="card border border-base-300 bg-base-100 shadow-sm">
                <div class="card-body items-center text-center">
                    <h2 class="card-title">{{ __('No changes yet') }}</h2>
                    <p class="text-sm text-base-content/70">{{ __("You haven't changed your Wi-Fi yet.") }}</p>
                    <a href="{{ route('wifi.settings') }}" class="btn btn-primary mt-2">{{ __('Change your Wi-Fi') }}</a>
                </div>
            </section>
        @else
            <livewire:request-status-poller :wifi-change-request-id="$wifiChangeRequest->id" />
        @endif

        <div class="flex flex-col gap-3 sm:flex-row">
            <a href="{{ route('dashboard') }}" class="btn btn-ghost gap-2">
                <x-icon name="arrow-left" class="h-4 w-4" />
                {{ __('Back to home') }}
            </a>
            <a href="{{ route('wifi.requests.history') }}" class="btn btn-ghost gap-2">
                <x-icon name="clock" class="h-4 w-4" />
                {{ __('See previous changes') }}
            </a>
        </div>
    </div>
@endsection
