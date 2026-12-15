@extends('layouts.app')

@section('title', __('Home').' - '.config('app.name', 'Wi-Fi Helper'))

@section('content')
    <div class="flex flex-col gap-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">
                {{ __('Welcome back, :name.', ['name' => $user->name]) }}
            </h1>
            <p class="mt-2 text-base text-base-content/70">
                {{ __('Here you can see your Wi-Fi name and change it whenever you need to.') }}
            </p>
        </div>

        @if ($router === null)
            <section class="card border border-base-300 bg-base-100 shadow-sm" role="status">
                <div class="card-body items-center text-center">
                    <div class="rounded-full bg-warning/10 p-3 text-warning">
                        <x-icon name="exclamation" class="h-6 w-6" />
                    </div>
                    <h2 class="card-title">{{ __("We couldn't find your Wi-Fi router") }}</h2>
                    <p class="max-w-md text-sm text-base-content/70">
                        {{ __('Please contact your internet provider for help. They can check your account and router for you.') }}
                    </p>
                </div>
            </section>
        @else
            <section class="card border border-base-300 bg-base-100 shadow-sm">
                <div class="card-body gap-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 class="card-title">{{ __('Your Wi-Fi') }}</h2>
                        <span @class([
                            'badge badge-soft',
                            'badge-success' => $router->status === \App\Enums\RouterStatus::Online,
                            'badge-error' => $router->status === \App\Enums\RouterStatus::Offline,
                            'badge-ghost' => $router->status === \App\Enums\RouterStatus::Unknown,
                        ])>
                            {{ match ($router->status) {
                                \App\Enums\RouterStatus::Online => __('Online'),
                                \App\Enums\RouterStatus::Offline => __('Offline'),
                                \App\Enums\RouterStatus::Unknown => __('Unknown'),
                            } }}
                        </span>
                    </div>

                    <div class="rounded-box bg-base-200 p-4">
                        <p class="text-sm text-base-content/60">{{ __('Wi-Fi name') }}</p>
                        @if ($ssid !== null)
                            <p class="mt-1 text-2xl font-semibold tracking-tight">{{ $ssid }}</p>
                        @else
                            <p class="mt-1 text-sm text-warning">
                                {{ $ssidUnavailable ?? __('The current Wi-Fi name is not available right now.') }}
                            </p>
                        @endif
                    </div>

                    <a href="{{ route('wifi.settings') }}" class="btn btn-primary btn-block gap-2">
                        <x-icon name="pencil" class="h-5 w-5" />
                        {{ __('Change Wi-Fi name or password') }}
                    </a>
                </div>
            </section>
        @endif

        <x-request-summary :request="$latestRequest">
            <a
                href="{{ $latestRequest === null ? route('wifi.settings') : route('wifi.requests.status', $latestRequest) }}"
                class="btn btn-outline btn-sm mt-4"
            >
                {{ $latestRequest === null ? __('Change your Wi-Fi') : __('See what happened') }}
            </a>
        </x-request-summary>

        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <a href="{{ route('wifi.requests.history') }}" class="btn btn-ghost gap-2">
                <x-icon name="clock" class="h-4 w-4" />
                {{ __('See previous changes') }}
            </a>
            <a href="{{ route('account.show') }}" class="btn btn-ghost gap-2">
                <x-icon name="user" class="h-4 w-4" />
                {{ __('My account') }}
            </a>
        </div>

        @if ($router !== null)
            <details class="collapse collapse-arrow border border-base-300 bg-base-100">
                <summary class="collapse-title text-sm font-medium">{{ __('About your router') }}</summary>
                <div class="collapse-content">
                    <x-router-details :router="$router" :ssid="$ssid" :ssid-unavailable="$ssidUnavailable" />
                </div>
            </details>
        @endif

        <section class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body">
                <h2 class="card-title text-base">{{ __('Need help?') }}</h2>
                <p class="text-sm text-base-content/70">
                    {{ __("If something doesn't look right, contact your internet provider. They can help you with your account and Wi-Fi.") }}
                </p>
            </div>
        </section>
    </div>
@endsection
