@extends('layouts.admin')

@section('title', __('Parameter mappings').' - '.config('app.name', 'Wi-Fi Helper'))

@section('content')
    <div class="flex flex-col gap-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">{{ __('Parameter mappings') }}</h1>
                <p class="mt-2 text-base text-base-content/70">
                    {{ __('Which TR-069/TR-181 parameters hold the SSID and password for each router model.') }}
                </p>
            </div>
            <a href="{{ route('admin.mappings.create') }}" class="btn btn-primary">{{ __('Create mapping') }}</a>
        </div>

        <form method="GET" action="{{ route('admin.mappings.index') }}" class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body grid gap-4 sm:grid-cols-3">
                <fieldset class="fieldset sm:col-span-2">
                    <legend class="fieldset-legend">{{ __('Search') }}</legend>
                    <input
                        type="search"
                        name="q"
                        value="{{ $filters['q'] ?? '' }}"
                        class="input w-full"
                        placeholder="{{ __('Manufacturer, model, firmware, or parameter path') }}"
                    >
                </fieldset>

                <fieldset class="fieldset">
                    <legend class="fieldset-legend">{{ __('Availability') }}</legend>
                    <select name="enabled" class="select w-full">
                        <option value="">{{ __('Any') }}</option>
                        <option value="1" @selected(($filters['enabled'] ?? '') === '1')>{{ __('Enabled') }}</option>
                        <option value="0" @selected(($filters['enabled'] ?? '') === '0')>{{ __('Disabled') }}</option>
                    </select>
                </fieldset>

                <div class="flex items-end gap-2 sm:col-span-3">
                    <button type="submit" class="btn btn-primary">{{ __('Search') }}</button>
                    <a href="{{ route('admin.mappings.index') }}" class="btn btn-ghost">{{ __('Reset') }}</a>
                </div>
            </div>
        </form>

        <section class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body gap-4">
                @if ($mappings->isEmpty())
                    <p class="text-sm text-base-content/70">{{ __('No parameter mappings match these filters.') }}</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>{{ __('Manufacturer') }}</th>
                                    <th>{{ __('Model') }}</th>
                                    <th>{{ __('Firmware') }}</th>
                                    <th>{{ __('Data model') }}</th>
                                    <th>{{ __('SSID parameter') }}</th>
                                    <th>{{ __('Password parameter') }}</th>
                                    <th>{{ __('Enabled') }}</th>
                                    <th class="text-right">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($mappings as $mapping)
                                    <tr>
                                        <td class="font-medium">{{ $mapping->manufacturer }}</td>
                                        <td>{{ $mapping->model }}</td>
                                        <td>{{ $mapping->firmware_version ?? __('Any firmware') }}</td>
                                        <td>{{ $mapping->data_model }}</td>
                                        <td class="break-all">{{ $mapping->ssid_parameter }}</td>
                                        <td class="break-all">{{ $mapping->password_parameter }}</td>
                                        <td>
                                            <span @class([
                                                'badge badge-soft',
                                                'badge-success' => $mapping->enabled,
                                                'badge-ghost' => ! $mapping->enabled,
                                            ])>
                                                {{ $mapping->enabled ? __('Enabled') : __('Disabled') }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="flex justify-end gap-2">
                                                <a href="{{ route('admin.mappings.edit', $mapping) }}" class="btn btn-ghost btn-xs">
                                                    {{ __('Edit') }}
                                                </a>
                                                <form method="POST" action="{{ route('admin.mappings.toggle', $mapping) }}">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit" class="btn btn-xs {{ $mapping->enabled ? 'btn-warning' : 'btn-success' }}">
                                                        {{ $mapping->enabled ? __('Disable') : __('Enable') }}
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-2">
                        {{ $mappings->links() }}
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection
