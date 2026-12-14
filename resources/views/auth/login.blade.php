@extends('layouts.app')

@section('title', __('Log in').' - '.config('app.name', 'Laravel'))

@section('content')
    <div class="mx-auto w-full max-w-md">
        <div class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body">
                <h1 class="text-2xl font-semibold tracking-tight">{{ __('Log in') }}</h1>
                <p class="mt-2 text-sm text-base-content/60">
                    {{ __('Use the username or email address provided by your ISP.') }}
                </p>

                @if (session('status'))
                    <div class="alert alert-warning mt-6" role="status">
                        {{ session('status') }}
                    </div>
                @endif

                <form class="mt-8 flex flex-col gap-6" method="POST" action="{{ route('login') }}">
                    @csrf

                    <div class="flex flex-col gap-2">
                        <label for="identity" class="text-sm font-medium">{{ __('Username or email') }}</label>
                        <input
                            id="identity"
                            name="identity"
                            type="text"
                            autocomplete="username"
                            inputmode="email"
                            required
                            autofocus
                            value="{{ old('identity') }}"
                            class="input"
                            @error('identity') aria-invalid="true" aria-describedby="identity-error" @enderror
                        >
                        @error('identity')
                            <p id="identity-error" class="text-error text-sm" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex flex-col gap-2">
                        <label for="password" class="text-sm font-medium">{{ __('Password') }}</label>
                        <input
                            id="password"
                            name="password"
                            type="password"
                            autocomplete="current-password"
                            required
                            class="input"
                            @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                        >
                        @error('password')
                            <p id="password-error" class="text-error text-sm" role="alert">{{ $message }}</p>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary">
                        {{ __('Log in') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
