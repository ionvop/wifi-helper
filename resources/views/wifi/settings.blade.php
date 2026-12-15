@extends('layouts.app')

@section('title', __('Change your Wi-Fi').' - '.config('app.name', 'Wi-Fi Helper'))

@section('content')
    <div class="flex flex-col gap-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">{{ __('Change your Wi-Fi') }}</h1>
            <p class="mt-2 text-base text-base-content/70">
                {{ __("Choose a new name and password for your Wi-Fi. You'll use these to connect your devices.") }}
            </p>
        </div>

        @if ($currentSsid !== null)
            <div class="alert alert-info alert-soft" role="status">
                <x-icon name="wifi" class="h-5 w-5" />
                <span>{{ __('Your Wi-Fi name is currently :name.', ['name' => $currentSsid]) }}</span>
            </div>
        @elseif ($ssidUnavailable !== null)
            <div class="alert alert-warning alert-soft" role="status">
                <x-icon name="exclamation" class="h-5 w-5" />
                <span>{{ $ssidUnavailable }}</span>
            </div>
        @endif

        @if ($router === null)
            <div class="alert alert-warning" role="status">
                <x-icon name="exclamation" class="h-5 w-5" />
                <span>{{ __("We couldn't find your Wi-Fi router. Please contact your internet provider for help.") }}</span>
            </div>
        @else
            <form
                class="card border border-base-300 bg-base-100 shadow-sm"
                method="POST"
                action="{{ route('wifi.settings.store') }}"
                data-block-offline
            >
                @csrf
                <div class="card-body gap-6">
                    <input type="hidden" name="router_id" value="{{ $router->id }}">
                    <input type="hidden" name="idempotency_key" value="{{ old('idempotency_key', $idempotencyKey) }}">

                    @if ($errors->has('router_id') || $errors->has('idempotency_key'))
                        <div class="alert alert-error alert-soft" role="alert">
                            <x-icon name="exclamation" class="h-5 w-5" />
                            <span>{{ $errors->first('router_id') ?: $errors->first('idempotency_key') }}</span>
                        </div>
                    @endif

                    <fieldset class="fieldset">
                        <legend class="fieldset-legend">{{ __('New Wi-Fi name') }}</legend>
                        <input
                            id="ssid"
                            name="ssid"
                            type="text"
                            maxlength="32"
                            autocomplete="off"
                            required
                            value="{{ old('ssid', $currentSsid) }}"
                            class="input input-lg w-full"
                            placeholder="{{ __('For example: Home Wi-Fi') }}"
                            @error('ssid') aria-invalid="true" aria-describedby="ssid-error" @enderror
                        >
                        <p class="label whitespace-normal">{{ __("This is the name you'll see when connecting to Wi-Fi.") }}</p>
                        @error('ssid')
                            <p id="ssid-error" class="text-error text-sm" role="alert">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    <fieldset class="fieldset">
                        <legend class="fieldset-legend">{{ __('New Wi-Fi password') }}</legend>
                        <x-password-toggle />
                        <p class="label whitespace-normal">{{ __("Use at least 8 characters. You'll need this to reconnect your devices.") }}</p>
                        @error('password')
                            <p id="password-error" class="text-error text-sm" role="alert">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    <fieldset class="fieldset">
                        <legend class="fieldset-legend">{{ __('Confirm new Wi-Fi password') }}</legend>
                        <x-password-toggle name="password_confirmation" />
                        @error('password_confirmation')
                            <p id="password_confirmation-error" class="text-error text-sm" role="alert">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    <div class="alert alert-warning alert-soft items-start">
                        <label class="flex items-start gap-3 text-sm">
                            <input
                                type="checkbox"
                                name="confirmed"
                                value="1"
                                required
                                class="checkbox checkbox-primary mt-0.5"
                                @error('confirmed') aria-invalid="true" aria-describedby="confirmed-error" @enderror
                            >
                            <span>{{ __("I understand that my devices will disconnect and I'll need to reconnect them with the new password.") }}</span>
                        </label>
                        @error('confirmed')
                            <p id="confirmed-error" class="text-error text-sm" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <button type="submit" class="btn btn-primary btn-lg gap-2">
                            <x-icon name="check" class="h-5 w-5" />
                            {{ __('Save my Wi-Fi changes') }}
                        </button>
                        <a href="{{ route('dashboard') }}" class="btn btn-ghost">{{ __('Cancel') }}</a>
                    </div>
                </div>
            </form>
        @endif
    </div>
@endsection
