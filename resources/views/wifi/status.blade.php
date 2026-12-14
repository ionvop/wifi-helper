@extends('layouts.app')

@section('title', __('Request status').' - '.config('app.name', 'Laravel'))

@section('content')
    <div class="card mx-auto w-full max-w-3xl border border-base-300 bg-base-100 shadow-sm">
        <div class="card-body">
            <h1 class="text-2xl font-semibold tracking-tight">{{ __('Request status') }}</h1>

            @if (session('status'))
                <div class="alert alert-warning mt-6" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @if ($wifiChangeRequest === null)
                <p class="mt-6 text-sm text-base-content/60" role="status">
                    {{ __('No configuration requests yet.') }}
                </p>
                <p class="mt-6 text-sm">
                    <a href="{{ route('wifi.settings') }}" class="link link-primary font-medium">{{ __('Change Wi-Fi settings') }}</a>
                </p>
            @else
                <livewire:request-status-poller :wifi-change-request-id="$wifiChangeRequest->id" />

                <p class="mt-6 text-sm">
                    <a href="{{ route('wifi.requests.history') }}" class="link link-primary font-medium">{{ __('View configuration history') }}</a>
                </p>
            @endif

            <p class="mt-6 text-sm">
                <a href="{{ route('dashboard') }}" class="link link-primary font-medium">{{ __('Back to dashboard') }}</a>
            </p>
        </div>
    </div>
@endsection
