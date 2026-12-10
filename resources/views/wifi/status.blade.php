@extends('layouts.app')

@section('title', __('Request status').' - '.config('app.name', 'Laravel'))

@section('content')
    <div class="mx-auto w-full max-w-3xl rounded-xl border border-slate-200 bg-white p-8 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <h1 class="text-2xl font-semibold tracking-tight">{{ __('Request status') }}</h1>

        @if (session('status'))
            <div class="mt-6 rounded-md bg-amber-50 p-3 text-sm text-amber-800 dark:bg-amber-950/50 dark:text-amber-200" role="status">
                {{ session('status') }}
            </div>
        @endif

        @if ($wifiChangeRequest === null)
            <p class="mt-6 text-sm text-slate-600 dark:text-slate-400" role="status">
                {{ __('No configuration requests yet.') }}
            </p>
            <p class="mt-6 text-sm">
                <a href="{{ route('wifi.settings') }}" class="font-medium text-slate-900 underline dark:text-slate-100">{{ __('Change Wi-Fi settings') }}</a>
            </p>
        @else
            <livewire:request-status-poller :wifi-change-request-id="$wifiChangeRequest->id" />

            <p class="mt-6 text-sm">
                <a href="{{ route('wifi.requests.history') }}" class="font-medium text-slate-900 underline dark:text-slate-100">{{ __('View configuration history') }}</a>
            </p>
        @endif

        <p class="mt-6 text-sm">
            <a href="{{ route('dashboard') }}" class="font-medium text-slate-900 underline dark:text-slate-100">{{ __('Back to dashboard') }}</a>
        </p>
    </div>
@endsection
