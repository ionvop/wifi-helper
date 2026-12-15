@extends('layouts.admin')

@section('title', __('Request #:id', ['id' => $wifiRequest->id]).' - '.config('app.name', 'Wi-Fi Helper'))

@section('content')
    <div class="flex flex-col gap-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <a href="{{ route('admin.requests.index') }}" class="link link-hover text-sm text-base-content/60">
                    {{ __('← Back to requests') }}
                </a>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight sm:text-3xl">
                    {{ __('Request #:id', ['id' => $wifiRequest->id]) }}
                </h1>
            </div>
            <x-admin-status-badge :status="$wifiRequest->status" class="badge-lg" />
        </div>

        @if ($retryMessage !== null)
            <div class="alert alert-warning alert-soft" role="status">
                <span>{{ $retryMessage }}</span>
            </div>
        @endif

        <div class="grid gap-4 lg:grid-cols-2">
            <section class="card border border-base-300 bg-base-100 shadow-sm">
                <div class="card-body gap-3">
                    <h2 class="card-title text-base">{{ __('Request') }}</h2>
                    <dl class="grid gap-2 text-sm">
                        <div class="flex justify-between gap-3">
                            <dt class="text-base-content/60">{{ __('Requested SSID') }}</dt>
                            <dd class="font-medium">{{ $wifiRequest->requested_ssid ?? '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-base-content/60">{{ __('Submitted') }}</dt>
                            <dd>{{ $wifiRequest->submitted_at?->format('M j, Y g:i A') ?? $wifiRequest->created_at?->format('M j, Y g:i A') ?? '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-base-content/60">{{ __('Completed') }}</dt>
                            <dd>{{ $wifiRequest->completed_at?->format('M j, Y g:i A') ?? '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-base-content/60">{{ __('Attempts') }}</dt>
                            <dd>{{ $wifiRequest->attempts }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-base-content/60">{{ __('Administrator retries') }}</dt>
                            <dd>{{ $wifiRequest->admin_retry_count }} / {{ $wifiRequest->retryLimit() }}</dd>
                        </div>
                    </dl>

                    @if ($wifiRequest->error_message !== null)
                        <div class="rounded-box bg-base-200 p-3 text-sm">
                            <p class="text-base-content/60">{{ __('Customer-safe error message') }}</p>
                            <p class="mt-1">{{ $wifiRequest->error_message }}</p>
                        </div>
                    @endif
                </div>
            </section>

            <section class="card border border-base-300 bg-base-100 shadow-sm">
                <div class="card-body gap-3">
                    <h2 class="card-title text-base">{{ __('Customer and router') }}</h2>
                    <dl class="grid gap-2 text-sm">
                        <div class="flex justify-between gap-3">
                            <dt class="text-base-content/60">{{ __('Customer') }}</dt>
                            <dd class="font-medium">{{ $wifiRequest->user?->name ?? '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-base-content/60">{{ __('Username') }}</dt>
                            <dd>{{ $wifiRequest->user?->username ?? '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-base-content/60">{{ __('ISP customer ID') }}</dt>
                            <dd>{{ $wifiRequest->user?->isp_customer_id ?? '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-base-content/60">{{ __('Router') }}</dt>
                            <dd>{{ $wifiRequest->router?->model ?? '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-base-content/60">{{ __('GenieACS device ID') }}</dt>
                            <dd class="break-all text-right">{{ $wifiRequest->router?->genieacs_device_id ?? '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-3">
                            <dt class="text-base-content/60">{{ __('Serial number') }}</dt>
                            <dd>{{ $wifiRequest->router?->serial_number ?? '—' }}</dd>
                        </div>
                    </dl>
                </div>
            </section>
        </div>

        <section class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body gap-3">
                <h2 class="card-title text-base">{{ __('Actions') }}</h2>

                @if ($wifiRequest->isRetryable())
                    <p class="text-sm text-base-content/70">
                        {{ __('Retry resumes the existing router task. No Wi-Fi password is read or displayed.') }}
                    </p>
                    <form method="POST" action="{{ route('admin.requests.retry', $wifiRequest) }}">
                        @csrf
                        <button type="submit" class="btn btn-primary">{{ __('Retry request') }}</button>
                    </form>
                @else
                    <p class="text-sm text-base-content/70">
                        {{ __('Retry is unavailable for this request.') }}
                    </p>
                @endif
            </div>
        </section>
    </div>
@endsection
