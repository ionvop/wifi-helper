@extends('layouts.admin')

@section('title', __('Routers').' - '.config('app.name', 'Wi-Fi Helper'))

@section('content')
    <div class="flex flex-col gap-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">{{ __('Routers') }}</h1>
                <p class="mt-2 text-base text-base-content/70">{{ __('Router assignments and GenieACS metadata.') }}</p>
            </div>
            <a href="{{ route('admin.routers.create') }}" class="btn btn-primary">{{ __('Assign router') }}</a>
        </div>

        <form method="GET" action="{{ route('admin.routers.index') }}" class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body grid gap-4 sm:grid-cols-3">
                <fieldset class="fieldset sm:col-span-2">
                    <legend class="fieldset-legend">{{ __('Search') }}</legend>
                    <input
                        type="search"
                        name="q"
                        value="{{ $filters['q'] ?? '' }}"
                        class="input w-full"
                        placeholder="{{ __('Device ID, serial, MAC, model, or customer') }}"
                    >
                </fieldset>

                <fieldset class="fieldset">
                    <legend class="fieldset-legend">{{ __('Status') }}</legend>
                    <select name="status" class="select w-full">
                        <option value="">{{ __('Any status') }}</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->value }}" @selected(($filters['status'] ?? '') === $status->value)>
                                {{ ucfirst($status->value) }}
                            </option>
                        @endforeach
                    </select>
                </fieldset>

                <div class="flex items-end gap-2 sm:col-span-3">
                    <button type="submit" class="btn btn-primary">{{ __('Search') }}</button>
                    <a href="{{ route('admin.routers.index') }}" class="btn btn-ghost">{{ __('Reset') }}</a>
                </div>
            </div>
        </form>

        <section class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body gap-4">
                @if ($routers->isEmpty())
                    <p class="text-sm text-base-content/70">{{ __('No routers match these filters.') }}</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>{{ __('Device ID') }}</th>
                                    <th>{{ __('Serial') }}</th>
                                    <th>{{ __('MAC') }}</th>
                                    <th>{{ __('Manufacturer / model') }}</th>
                                    <th>{{ __('Firmware') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th>{{ __('Customer') }}</th>
                                    <th class="text-right">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($routers as $router)
                                    <tr>
                                        <td class="break-all">{{ $router->genieacs_device_id ?? '—' }}</td>
                                        <td>{{ $router->serial_number ?? '—' }}</td>
                                        <td>{{ $router->mac_address ?? '—' }}</td>
                                        <td>{{ $router->manufacturer ?? '—' }} / {{ $router->model ?? '—' }}</td>
                                        <td>{{ $router->firmware_version ?? '—' }}</td>
                                        <td>
                                            <span @class([
                                                'badge badge-soft',
                                                'badge-success' => $router->status === \App\Enums\RouterStatus::Online,
                                                'badge-error' => $router->status === \App\Enums\RouterStatus::Offline,
                                                'badge-ghost' => $router->status === \App\Enums\RouterStatus::Unknown,
                                            ])>
                                                {{ ucfirst($router->status->value) }}
                                            </span>
                                        </td>
                                        <td>
                                            @if ($router->user !== null)
                                                <a href="{{ route('admin.customers.edit', $router->user) }}" class="link link-hover">
                                                    {{ $router->user->name }}
                                                </a>
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td class="text-right">
                                            <a href="{{ route('admin.routers.edit', $router) }}" class="btn btn-ghost btn-xs">
                                                {{ __('Edit') }}
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-2">
                        {{ $routers->links() }}
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection
