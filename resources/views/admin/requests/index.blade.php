@extends('layouts.admin')

@section('title', __('Requests').' - '.config('app.name', 'Wi-Fi Helper'))

@section('content')
    <div class="flex flex-col gap-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">{{ __('Configuration requests') }}</h1>
            <p class="mt-2 text-base text-base-content/70">
                {{ __('Requests across all customers. Wi-Fi passwords are never shown.') }}
            </p>
        </div>

        <form method="GET" action="{{ route('admin.requests.index') }}" class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <fieldset class="fieldset">
                    <legend class="fieldset-legend">{{ __('Status') }}</legend>
                    <select name="status" class="select w-full">
                        <option value="">{{ __('Any status') }}</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>
                                {{ $status->label() }}
                            </option>
                        @endforeach
                    </select>
                </fieldset>

                <fieldset class="fieldset">
                    <legend class="fieldset-legend">{{ __('Customer') }}</legend>
                    <select name="customer_id" class="select w-full">
                        <option value="">{{ __('Any customer') }}</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected((string) ($filters['customer_id'] ?? '') === (string) $customer->id)>
                                {{ $customer->name }}@if ($customer->username) ({{ $customer->username }})@endif
                            </option>
                        @endforeach
                    </select>
                </fieldset>

                <fieldset class="fieldset">
                    <legend class="fieldset-legend">{{ __('Router') }}</legend>
                    <select name="router_id" class="select w-full">
                        <option value="">{{ __('Any router') }}</option>
                        @foreach ($routers as $router)
                            <option value="{{ $router->id }}" @selected((string) ($filters['router_id'] ?? '') === (string) $router->id)>
                                {{ $router->genieacs_device_id ?? '#'.$router->id }}@if ($router->model) — {{ $router->model }}@endif
                            </option>
                        @endforeach
                    </select>
                </fieldset>

                <fieldset class="fieldset">
                    <legend class="fieldset-legend">{{ __('Wi-Fi name contains') }}</legend>
                    <input
                        type="search"
                        name="ssid"
                        value="{{ $filters['ssid'] ?? '' }}"
                        class="input w-full"
                        placeholder="{{ __('Search SSID') }}"
                    >
                </fieldset>

                <fieldset class="fieldset">
                    <legend class="fieldset-legend">{{ __('From date') }}</legend>
                    <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" class="input w-full">
                </fieldset>

                <fieldset class="fieldset">
                    <legend class="fieldset-legend">{{ __('To date') }}</legend>
                    <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" class="input w-full">
                </fieldset>

                <div class="flex items-end gap-2 sm:col-span-2">
                    <button type="submit" class="btn btn-primary">{{ __('Apply filters') }}</button>
                    <a href="{{ route('admin.requests.index') }}" class="btn btn-ghost">{{ __('Reset') }}</a>
                </div>
            </div>
        </form>

        <section class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body gap-4">
                @if ($requests->isEmpty())
                    <p class="text-sm text-base-content/70">{{ __('No requests match these filters.') }}</p>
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
                                    <th>{{ __('Completed') }}</th>
                                    <th>{{ __('Attempts') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($requests as $wifiRequest)
                                    <tr>
                                        <td>
                                            <a href="{{ route('admin.requests.show', $wifiRequest) }}" class="link link-primary">
                                                #{{ $wifiRequest->id }}
                                            </a>
                                        </td>
                                        <td>{{ $wifiRequest->user?->name ?? '—' }}</td>
                                        <td>{{ $wifiRequest->router?->model ?? $wifiRequest->router?->genieacs_device_id ?? '—' }}</td>
                                        <td>{{ $wifiRequest->requested_ssid ?? '—' }}</td>
                                        <td><x-admin-status-badge :status="$wifiRequest->status" /></td>
                                        <td class="whitespace-nowrap">
                                            {{ $wifiRequest->submitted_at?->format('M j, Y g:i A') ?? $wifiRequest->created_at?->format('M j, Y g:i A') ?? '—' }}
                                        </td>
                                        <td class="whitespace-nowrap">
                                            {{ $wifiRequest->completed_at?->format('M j, Y g:i A') ?? '—' }}
                                        </td>
                                        <td>{{ $wifiRequest->attempts }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-2">
                        {{ $requests->links() }}
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection
