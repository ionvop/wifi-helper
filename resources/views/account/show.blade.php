@extends('layouts.app')

@section('title', __('Account').' - '.config('app.name', 'Laravel'))

@section('content')
    <div class="card mx-auto w-full max-w-3xl border border-base-300 bg-base-100 shadow-sm">
        <div class="card-body">
            <h1 class="text-2xl font-semibold tracking-tight">{{ __('Account') }}</h1>
            <p class="mt-3 text-sm text-base-content/60">
                {{ __('Detailed account management will be available in a later phase.') }}
            </p>
            <p class="mt-6 text-sm">
                <a href="{{ route('dashboard') }}" class="link link-primary font-medium">{{ __('Back to dashboard') }}</a>
            </p>
        </div>
    </div>
@endsection
