@extends('layouts.app')

@section('title', __('Wi-Fi settings').' - '.config('app.name', 'Laravel'))

@section('content')
    <div class="card mx-auto w-full max-w-3xl border border-base-300 bg-base-100 shadow-sm">
        <div class="card-body">
            <h1 class="text-2xl font-semibold tracking-tight">{{ __('Wi-Fi settings') }}</h1>
            <p class="mt-3 text-sm text-base-content/60">
                {{ __('Enter a new Wi-Fi name and password. One combined configuration applies to all bands.') }}
            </p>

            @if ($currentSsid !== null)
                <p class="mt-4 text-sm text-base-content/60">
                    {{ __('Current Wi-Fi name') }}: <span class="font-medium">{{ $currentSsid }}</span>
                </p>
            @elseif ($ssidUnavailable !== null)
                <p class="mt-4 text-sm text-base-content/60">{{ $ssidUnavailable }}</p>
            @endif

            @if ($router === null)
                <p class="alert alert-warning mt-6" role="status">
                    {{ __('A router must be assigned to your account before Wi-Fi settings can be changed.') }}
                </p>
            @else
                <form class="mt-8 flex flex-col gap-6" method="POST" action="{{ route('wifi.settings.store') }}" data-block-offline>
                    @csrf
                    <input type="hidden" name="router_id" value="{{ $router->id }}">
                    <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">

                    <div class="flex flex-col gap-2">
                        <label for="ssid" class="text-sm font-medium">{{ __('New Wi-Fi name') }}</label>
                        <input
                            id="ssid"
                            name="ssid"
                            type="text"
                            maxlength="32"
                            autocomplete="off"
                            required
                            value="{{ old('ssid') }}"
                            class="input"
                            @error('ssid') aria-invalid="true" aria-describedby="ssid-error" @enderror
                        >
                        <p class="text-xs text-base-content/60">{{ __('Up to 32 letters, numbers, spaces, dots, hyphens, or underscores.') }}</p>
                        @error('ssid')
                            <p id="ssid-error" class="text-error text-sm" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-2">
                        <label for="password" class="text-sm font-medium">{{ __('New Wi-Fi password') }}</label>
                        <x-password-toggle />
                        <p class="text-xs text-base-content/60">{{ __('8 to 63 printable characters.') }}</p>
                        @error('password')
                            <p id="password-error" class="text-error text-sm" role="alert">{{ $message }}</p>
                        @enderror
                        @error('router_id')
                            <p class="text-error text-sm" role="alert">{{ $message }}</p>
                        @enderror
                        @error('idempotency_key')
                            <p class="text-error text-sm" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="alert alert-warning flex-col items-start gap-2">
                        <label class="flex items-start gap-3 text-sm">
                            <input
                                type="checkbox"
                                name="confirmed"
                                value="1"
                                required
                                class="checkbox checkbox-primary mt-0.5"
                                @error('confirmed') aria-invalid="true" aria-describedby="confirmed-error" @enderror
                            >
                            <span>{{ __('I understand that connected devices may be disconnected and will need the new Wi-Fi password.') }}</span>
                        </label>
                        @error('confirmed')
                            <p id="confirmed-error" class="text-error text-sm" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <button type="submit" class="btn btn-primary">
                            {{ __('Submit Wi-Fi change request') }}
                        </button>
                        <a href="{{ route('dashboard') }}" class="link link-primary text-sm font-medium">{{ __('Back to dashboard') }}</a>
                    </div>
                </form>
            @endif
        </div>
    </div>
@endsection
