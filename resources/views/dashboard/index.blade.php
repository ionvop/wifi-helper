@extends('layouts.app')

@section('title', __('Dashboard').' - '.config('app.name', 'Laravel'))

@section('content')
    <div class="mx-auto flex w-full max-w-4xl flex-col gap-6">
        <div>
            <h1 class="text-3xl font-semibold tracking-tight">{{ __('Dashboard') }}</h1>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                {{ __('Welcome back, :name.', ['name' => $user->name]) }}
            </p>
        </div>

        <section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-lg font-semibold">{{ __('Account') }}</h2>
            <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-sm text-slate-500 dark:text-slate-400">{{ __('Name') }}</dt>
                    <dd class="mt-1 text-sm font-medium">{{ $user->name }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-slate-500 dark:text-slate-400">{{ __('ISP customer ID') }}</dt>
                    <dd class="mt-1 text-sm font-medium">{{ $user->isp_customer_id ?? '—' }}</dd>
                </div>
            </dl>
        </section>

        @if ($router === null)
            <section class="rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center shadow-sm dark:border-slate-700 dark:bg-slate-900" role="status">
                <h2 class="text-lg font-semibold">{{ __('No router assigned') }}</h2>
                <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                    {{ __('We could not find a router assigned to your account. Please contact your ISP for assistance.') }}
                </p>
            </section>
        @else
            <x-router-details :router="$router" :ssid="$ssid" :ssid-unavailable="$ssidUnavailable">
                <a href="{{ route('router.show', $router) }}" class="mt-4 inline-flex rounded-md bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2 dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white">
                    {{ __('View router details') }}
                </a>
            </x-router-details>
        @endif

        <x-request-summary :request="$latestRequest">
            <p class="mt-4 text-sm">
                @if ($latestRequest === null)
                    <a href="{{ route('wifi.settings') }}" class="font-medium text-slate-900 underline dark:text-slate-100">
                        {{ __('Change Wi-Fi settings') }}
                    </a>
                @else
                    <a href="{{ route('wifi.requests.status', $latestRequest) }}" class="font-medium text-slate-900 underline dark:text-slate-100">
                        {{ __('View request status') }}
                    </a>
                @endif
            </p>
        </x-request-summary>
    </div>
@endsection
