@extends('layouts.app')

@section('title', __('Dashboard').' - '.config('app.name', 'Laravel'))

@section('content')
    <div class="mx-auto w-full max-w-4xl">
        <h1 class="text-3xl font-semibold tracking-tight">{{ __('Dashboard') }}</h1>
        <p class="mt-2 text-sm text-slate-600 dark:text-slate-400">
            {{ __('Welcome back, :name.', ['name' => $user->name]) }}
        </p>

        <section class="mt-8 rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-lg font-semibold">{{ __('Account') }}</h2>
            <dl class="mt-4 grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-sm text-slate-500 dark:text-slate-400">{{ __('Name') }}</dt>
                    <dd class="mt-1 text-sm font-medium">{{ $user->name }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-slate-500 dark:text-slate-400">{{ __('ISP customer ID') }}</dt>
                    <dd class="mt-1 text-sm font-medium">{{ $user->isp_customer_id ?? '—' }}</dd>
                </div>
            </dl>
        </section>

        <p class="mt-6 text-sm text-slate-500 dark:text-slate-400">
            {{ __('Router details and Wi-Fi settings will appear here in the next phase.') }}
        </p>
    </div>
@endsection
