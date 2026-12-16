@extends('layouts.app')

@section('title', __('My account').' - '.config('app.name', 'Wi-Fi Helper'))

@section('content')
    @php($user = auth()->user())

    <div class="flex flex-col gap-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">{{ __('My account') }}</h1>
            <p class="mt-2 text-base text-base-content/70">{{ __('Your account details.') }}</p>
        </div>

        <section class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body gap-4">
                <div>
                    <p class="text-sm text-base-content/60">{{ __('Name') }}</p>
                    <p class="mt-1 text-lg font-medium">{{ $user->name }}</p>
                </div>
                <div>
                    <p class="text-sm text-base-content/60">{{ __('Customer number') }}</p>
                    <p class="mt-1 text-lg font-medium">{{ $user->isp_customer_id ?? '—' }}</p>
                </div>
            </div>
        </section>

        <div class="alert alert-info alert-soft" role="status">
            <x-icon name="question" class="h-5 w-5" />
            <span>{{ __('To change your name, email, or password, contact your internet provider.') }}</span>
        </div>

        <a href="{{ route('pwa.install') }}" class="btn btn-outline gap-2 self-start">
            <x-icon name="download" class="h-4 w-4" />
            {{ __('PWA install guide') }}
        </a>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-outline gap-2">
                <x-icon name="logout" class="h-4 w-4" />
                {{ __('Sign out') }}
            </button>
        </form>
    </div>
@endsection
