@extends('layouts.app')

@section('title', __('Log in').' - '.config('app.name', 'Laravel'))

@section('content')
    <div class="mx-auto w-full max-w-md">
        <div class="rounded-xl border border-slate-200 bg-white p-8 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h1 class="text-2xl font-semibold tracking-tight">{{ __('Log in') }}</h1>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
                {{ __('Use the username or email address provided by your ISP.') }}
            </p>

            @if (session('status'))
                <div class="mt-6 rounded-md bg-amber-50 p-3 text-sm text-amber-800 dark:bg-amber-950/50 dark:text-amber-200" role="status">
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
                        class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-500 dark:border-slate-700 dark:bg-slate-950"
                        @error('identity') aria-invalid="true" aria-describedby="identity-error" @enderror
                    >
                    @error('identity')
                        <p id="identity-error" class="text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>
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
                        class="rounded-md border border-slate-300 bg-white px-3 py-2 text-sm shadow-sm focus:border-slate-500 focus:outline-none focus:ring-2 focus:ring-slate-500 dark:border-slate-700 dark:bg-slate-950"
                        @error('password') aria-invalid="true" aria-describedby="password-error" @enderror
                    >
                    @error('password')
                        <p id="password-error" class="text-sm text-red-600 dark:text-red-400" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <button type="submit" class="rounded-md bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2 dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white">
                    {{ __('Log in') }}
                </button>
            </form>
        </div>
    </div>
@endsection
