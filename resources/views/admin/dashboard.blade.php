@extends('layouts.admin')

@section('title', __('Dashboard').' - '.config('app.name', 'Wi-Fi Helper'))

@section('content')
    <div class="flex flex-col gap-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">{{ __('Operations overview') }}</h1>
            <p class="mt-2 text-base text-base-content/70">
                {{ __('A summary of customer accounts, routers, and configuration requests.') }}
            </p>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <a href="{{ route('admin.customers.index') }}" class="card border border-base-300 bg-base-100 shadow-sm transition hover:border-primary/40">
                <div class="card-body gap-1 p-5">
                    <span class="text-sm text-base-content/60">{{ __('Customers') }}</span>
                    <span class="text-3xl font-semibold">{{ $customerTotal }}</span>
                </div>
            </a>

            <a href="{{ route('admin.routers.index') }}" class="card border border-base-300 bg-base-100 shadow-sm transition hover:border-primary/40">
                <div class="card-body gap-1 p-5">
                    <span class="text-sm text-base-content/60">{{ __('Routers') }}</span>
                    <span class="text-3xl font-semibold">{{ $routerTotal }}</span>
                </div>
            </a>

            <a href="{{ route('admin.requests.index') }}" class="card border border-base-300 bg-base-100 shadow-sm transition hover:border-primary/40">
                <div class="card-body gap-1 p-5">
                    <span class="text-sm text-base-content/60">{{ __('Requests') }}</span>
                    <span class="text-3xl font-semibold">{{ $requestTotal }}</span>
                </div>
            </a>

            <a
                href="{{ route('admin.requests.index', ['status' => \App\Enums\WifiRequestStatus::Failed->value]) }}"
                class="card border border-base-300 bg-base-100 shadow-sm transition hover:border-error/40"
            >
                <div class="card-body gap-1 p-5">
                    <span class="text-sm text-base-content/60">{{ __('Needs attention') }}</span>
                    <span class="text-3xl font-semibold text-error">
                        {{ ($requestCounts[\App\Enums\WifiRequestStatus::Failed->value] ?? 0) + ($requestCounts[\App\Enums\WifiRequestStatus::TimedOut->value] ?? 0) }}
                    </span>
                </div>
            </a>
        </div>

        <div class="grid gap-4 lg:grid-cols-3">
            <section class="card border border-base-300 bg-base-100 shadow-sm">
                <div class="card-body gap-3">
                    <h2 class="card-title text-base">{{ __('Customers by status') }}</h2>
                    <ul class="flex flex-col gap-2 text-sm">
                        @foreach (\App\Enums\AccountStatus::cases() as $status)
                            <li class="flex items-center justify-between gap-3">
                                <span class="text-base-content/70">{{ ucfirst($status->value) }}</span>
                                <span class="badge badge-ghost">{{ $customerCounts[$status->value] ?? 0 }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>

            <section class="card border border-base-300 bg-base-100 shadow-sm">
                <div class="card-body gap-3">
                    <h2 class="card-title text-base">{{ __('Routers by status') }}</h2>
                    <ul class="flex flex-col gap-2 text-sm">
                        @foreach (\App\Enums\RouterStatus::cases() as $status)
                            <li class="flex items-center justify-between gap-3">
                                <span class="text-base-content/70">{{ ucfirst($status->value) }}</span>
                                <span class="badge badge-ghost">{{ $routerCounts[$status->value] ?? 0 }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>

            <section class="card border border-base-300 bg-base-100 shadow-sm">
                <div class="card-body gap-3">
                    <h2 class="card-title text-base">{{ __('Requests by status') }}</h2>
                    <ul class="flex flex-col gap-2 text-sm">
                        @foreach (\App\Enums\WifiRequestStatus::cases() as $status)
                            <li class="flex items-center justify-between gap-3">
                                <a
                                    href="{{ route('admin.requests.index', ['status' => $status->value]) }}"
                                    class="text-base-content/70 hover:text-primary"
                                >
                                    {{ $status->label() }}
                                </a>
                                <span class="badge badge-ghost">{{ $requestCounts[$status->value] ?? 0 }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        </div>

        <section class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body gap-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="card-title text-base">{{ __('Recent failures needing attention') }}</h2>
                    <a
                        href="{{ route('admin.requests.index', ['status' => \App\Enums\WifiRequestStatus::Failed->value]) }}"
                        class="btn btn-ghost btn-sm"
                    >
                        {{ __('View requests') }}
                    </a>
                </div>

                @if ($recentFailures->isEmpty())
                    <p class="text-sm text-base-content/70">{{ __('No failed or timed-out requests.') }}</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>{{ __('Request') }}</th>
                                    <th>{{ __('Customer') }}</th>
                                    <th>{{ __('Router') }}</th>
                                    <th>{{ __('Requested SSID') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th>{{ __('Submitted') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recentFailures as $failure)
                                    <tr>
                                        <td>
                                            <a href="{{ route('admin.requests.show', $failure) }}" class="link link-primary">
                                                #{{ $failure->id }}
                                            </a>
                                        </td>
                                        <td>{{ $failure->user?->name ?? '—' }}</td>
                                        <td>{{ $failure->router?->model ?? $failure->router?->genieacs_device_id ?? '—' }}</td>
                                        <td>{{ $failure->requested_ssid ?? '—' }}</td>
                                        <td><x-admin-status-badge :status="$failure->status" /></td>
                                        <td class="whitespace-nowrap">
                                            {{ $failure->submitted_at?->format('M j, Y g:i A') ?? $failure->created_at?->format('M j, Y g:i A') ?? '—' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection
