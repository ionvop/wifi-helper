@extends('layouts.app')

@section('title', __('Wi-Fi settings').' - '.config('app.name', 'Laravel'))

@section('content')
    <div class="mx-auto w-full max-w-3xl rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8 dark:border-slate-800 dark:bg-slate-900">
        <h1 class="text-2xl font-semibold tracking-tight">{{ __('Wi-Fi settings') }}</h1>
        <p class="mt-3 text-sm text-slate-600 dark:text-slate-400">
            {{ __('Enter a new Wi-Fi name and password. One combined configuration applies to all bands.') }}
        </p>

        @if ($currentSsid !== null)
            <p class="mt-4 text-sm text-slate-600 dark:text-slate-400">
                {{ __('Current Wi-Fi name') }}: <span class="font-medium">{{ $currentSsid }}</span>
            </p>
        @elseif ($ssidUnavailable !== null)
            <p class="mt-4 text-sm text-slate-600 dark:text-slate-400">{{ $ssidUnavailable }}</p>
        @endif

        @if ($router === null)
            <p class="mt-6 rounded-md bg-amber-50 p-3 text-sm text-amber-800 dark:bg-amber-950/50 dark:text-amber-200" role="status">
                {{ __('A router must be assigned to your account before Wi-Fi settings can be changed.') }}
            </p>
        @else
            <form class="mt-8 flex flex-col gap-6" method="POST" action="{{ route('wifi.settings.store') }}" data-block-offline>
                @csrf
                <p
                    data-pwa-offline-warning
                    hidden
                    class="rounded-md bg-amber-50 p-3 text-sm text-amber-800 dark:bg-amber-950/50 dark:text-amber-200"
                    role="status"
                >
                    {{ __('You are offline. Wi-Fi changes cannot be submitted until the connection returns.') }}
                </p>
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
                        class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-500 dark:border-slate-700 dark:bg-slate-950"
                        @error('ssid') aria-invalid="true" aria-describedby="ssid-error" @enderror
                    >
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Up to 32 letters, numbers, spaces, dots, hyphens, or underscores.') }}</p>
                    @error('ssid')
                        <p id="ssid-error" class="text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col gap-2">
                    <label for="password" class="text-sm font-medium">{{ __('New Wi-Fi password') }}</label>
                    <livewire:password-toggle />
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('8 to 63 printable characters.') }}</p>
                    @error('password')
                        <p id="password-error" class="text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>
                    @enderror
                    @error('router_id')
                        <p class="text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>
                    @enderror
                    @error('idempotency_key')
                        <p class="text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col gap-2 rounded-md border border-amber-200 bg-amber-50 p-4 dark:border-amber-900 dark:bg-amber-950/40">
                    <label class="flex items-start gap-3 text-sm text-amber-900 dark:text-amber-100">
                        <input
                            type="checkbox"
                            name="confirmed"
                            value="1"
                            required
                            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-slate-900 focus:ring-slate-500 dark:border-slate-700 dark:bg-slate-950"
                            @error('confirmed') aria-invalid="true" aria-describedby="confirmed-error" @enderror
                        >
                        <span>{{ __('I understand that connected devices may be disconnected and will need the new Wi-Fi password.') }}</span>
                    </label>
                    @error('confirmed')
                        <p id="confirmed-error" class="text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <button type="submit" class="rounded-md bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2 dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white">
                        {{ __('Submit Wi-Fi change request') }}
                    </button>
                    <a href="{{ route('dashboard') }}" class="text-sm font-medium text-slate-900 underline dark:text-slate-100">{{ __('Back to dashboard') }}</a>
                </div>
            </form>
        @endif
    </div>
@endsection
