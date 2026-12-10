@extends('layouts.app')

@section('title', __('Router details').' - '.config('app.name', 'Laravel'))

@section('content')
    <div class="mx-auto flex w-full max-w-4xl flex-col gap-6">
        <div>
            <h1 class="text-3xl font-semibold tracking-tight">{{ __('Router details') }}</h1>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                {{ __('Router information for :name.', ['name' => $user->name]) }}
            </p>
        </div>

        <x-router-details :router="$router" :ssid="$ssid" :ssid-unavailable="$ssidUnavailable">
            <p class="mt-4 text-sm">
                <a href="{{ route('dashboard') }}" class="font-medium text-slate-900 underline dark:text-slate-100">
                    {{ __('Back to dashboard') }}
                </a>
            </p>
        </x-router-details>

        <x-request-summary :request="$latestRequest">
            <p class="mt-4 text-sm">
                <a href="{{ route('wifi.requests.status') }}" class="font-medium text-slate-900 underline dark:text-slate-100">
                    {{ __('View request status') }}
                </a>
            </p>
        </x-request-summary>
    </div>
@endsection
