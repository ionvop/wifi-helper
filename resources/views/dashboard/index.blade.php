@extends('layouts.app')

@section('title', __('Dashboard').' - '.config('app.name', 'Laravel'))

@section('content')
    <div class="mx-auto flex w-full max-w-4xl flex-col gap-6">
        <div>
            <h1 class="text-3xl font-semibold tracking-tight">{{ __('Dashboard') }}</h1>
            <p class="mt-2 text-sm text-base-content/60">
                {{ __('Welcome back, :name.', ['name' => $user->name]) }}
            </p>
        </div>

        <section class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body">
                <h2 class="card-title">{{ __('Account') }}</h2>
                <dl class="mt-2 grid gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm text-base-content/60">{{ __('Name') }}</dt>
                        <dd class="mt-1 text-sm font-medium">{{ $user->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm text-base-content/60">{{ __('ISP customer ID') }}</dt>
                        <dd class="mt-1 text-sm font-medium">{{ $user->isp_customer_id ?? '—' }}</dd>
                    </div>
                </dl>
            </div>
        </section>

        @if ($router === null)
            <section class="card border border-dashed border-base-300 bg-base-100 p-8 text-center shadow-sm" role="status">
                <h2 class="card-title justify-center">{{ __('No router assigned') }}</h2>
                <p class="mt-2 text-sm text-base-content/60">
                    {{ __('We could not find a router assigned to your account. Please contact your ISP for assistance.') }}
                </p>
            </section>
        @else
            <x-router-details :router="$router" :ssid="$ssid" :ssid-unavailable="$ssidUnavailable">
                <a href="{{ route('router.show', $router) }}" class="btn btn-primary mt-4">
                    {{ __('View router details') }}
                </a>
            </x-router-details>
        @endif

        <x-request-summary :request="$latestRequest">
            <p class="mt-4 text-sm">
                @if ($latestRequest === null)
                    <a href="{{ route('wifi.settings') }}" class="link link-primary font-medium">
                        {{ __('Change Wi-Fi settings') }}
                    </a>
                @else
                    <a href="{{ route('wifi.requests.status', $latestRequest) }}" class="link link-primary font-medium">
                        {{ __('View request status') }}
                    </a>
                @endif
            </p>
        </x-request-summary>
    </div>
@endsection
