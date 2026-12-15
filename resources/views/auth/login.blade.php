@extends('layouts.app')

@section('title', __('Sign in').' - '.config('app.name', 'Wi-Fi Helper'))

@section('content')
    <div class="mx-auto w-full max-w-md">
        <div class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body gap-6">
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">{{ __('Sign in') }}</h1>
                    <p class="mt-2 text-sm text-base-content/70">
                        {{ __('Sign in to change your Wi-Fi name or password.') }}
                    </p>
                </div>

                @if (session('status'))
                    <div class="alert alert-warning alert-soft" role="status">
                        <span>{{ session('status') }}</span>
                    </div>
                @endif

                <form class="flex flex-col gap-5" method="POST" action="{{ route('login') }}">
                    @csrf

                    <fieldset class="fieldset">
                        <legend class="fieldset-legend">{{ __('Username or email') }}</legend>
                        <input
                            id="identity"
                            name="identity"
                            type="text"
                            autocomplete="username"
                            inputmode="email"
                            required
                            autofocus
                            value="{{ old('identity') }}"
                            class="input input-lg w-full"
                            @error('identity') aria-invalid="true" aria-describedby="identity-error" @enderror
                        >
                        @error('identity')
                            <p id="identity-error" class="text-error text-sm" role="alert">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    <fieldset class="fieldset">
                        <legend class="fieldset-legend">{{ __('Password') }}</legend>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            required
                            class="input input-lg w-full"
                            @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                        >
                        @error('password')
                            <p id="password-error" class="text-error text-sm" role="alert">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    <button type="submit" class="btn btn-primary btn-lg btn-block">
                        {{ __('Sign in') }}
                    </button>
                </form>

                <p class="text-center text-sm text-base-content/60">
                    {{ __('Your username and password were provided by your internet provider.') }}
                </p>
            </div>
        </div>
    </div>
@endsection
