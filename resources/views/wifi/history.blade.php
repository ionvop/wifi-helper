@extends('layouts.app')

@section('title', __('Configuration history').' - '.config('app.name', 'Laravel'))

@section('content')
    <div class="mx-auto w-full max-w-3xl rounded-xl border border-slate-200 bg-white p-8 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <h1 class="text-2xl font-semibold tracking-tight">{{ __('Configuration history') }}</h1>
        <p class="mt-3 text-sm text-slate-600 dark:text-slate-400">
            {{ __('Configuration history will be available in a later phase.') }}
        </p>
        <p class="mt-6 text-sm">
            <a href="{{ route('dashboard') }}" class="font-medium text-slate-900 underline dark:text-slate-100">{{ __('Back to dashboard') }}</a>
        </p>
    </div>
@endsection
