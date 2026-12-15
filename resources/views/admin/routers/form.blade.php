@extends('layouts.admin')

@section('title', ($router === null ? __('Assign router') : __('Edit router')).' - '.config('app.name', 'Wi-Fi Helper'))

@section('content')
    @php
        $isEdit = $router !== null;
        $action = $isEdit ? route('admin.routers.update', $router) : route('admin.routers.store');
    @endphp

    <div class="flex flex-col gap-6">
        <div>
            <a href="{{ route('admin.routers.index') }}" class="link link-hover text-sm text-base-content/60">
                {{ __('← Back to routers') }}
            </a>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight sm:text-3xl">
                {{ $isEdit ? __('Edit router') : __('Assign router') }}
            </h1>
        </div>

        <form method="POST" action="{{ $action }}" class="card border border-base-300 bg-base-100 shadow-sm">
            @csrf
            @if ($isEdit)
                @method('PATCH')
            @endif

            <div class="card-body grid gap-4 sm:grid-cols-2">
                <fieldset class="fieldset sm:col-span-2">
                    <legend class="fieldset-legend">{{ __('Customer') }}</legend>
                    <select name="user_id" class="select w-full" required>
                        <option value="">{{ __('Select a customer') }}</option>
                        @foreach ($customers as $customer)
                            <option
                                value="{{ $customer->id }}"
                                @selected((string) old('user_id', $router?->user_id) === (string) $customer->id)
                            >
                                {{ $customer->name }}@if ($customer->username) ({{ $customer->username }})@endif
                            </option>
                        @endforeach
                    </select>
                    @error('user_id')
                        <p class="text-error text-sm">{{ $message }}</p>
                    @enderror
                </fieldset>

                <fieldset class="fieldset">
                    <legend class="fieldset-legend">{{ __('GenieACS device ID') }}</legend>
                    <input
                        type="text"
                        name="genieacs_device_id"
                        value="{{ old('genieacs_device_id', $router?->genieacs_device_id) }}"
                        class="input w-full"
                        required
                        @error('genieacs_device_id') aria-invalid="true" @enderror
                    >
                    @error('genieacs_device_id')
                        <p class="text-error text-sm">{{ $message }}</p>
                    @enderror
                </fieldset>

                <fieldset class="fieldset">
                    <legend class="fieldset-legend">{{ __('Serial number') }}</legend>
                    <input
                        type="text"
                        name="serial_number"
                        value="{{ old('serial_number', $router?->serial_number) }}"
                        class="input w-full"
                        @error('serial_number') aria-invalid="true" @enderror
                    >
                    @error('serial_number')
                        <p class="text-error text-sm">{{ $message }}</p>
                    @enderror
                </fieldset>

                <fieldset class="fieldset">
                    <legend class="fieldset-legend">{{ __('MAC address') }}</legend>
                    <input
                        type="text"
                        name="mac_address"
                        value="{{ old('mac_address', $router?->mac_address) }}"
                        class="input w-full"
                        placeholder="00:11:22:33:44:55"
                        @error('mac_address') aria-invalid="true" @enderror
                    >
                    @error('mac_address')
                        <p class="text-error text-sm">{{ $message }}</p>
                    @enderror
                </fieldset>

                <fieldset class="fieldset">
                    <legend class="fieldset-legend">{{ __('Manufacturer') }}</legend>
                    <input
                        type="text"
                        name="manufacturer"
                        value="{{ old('manufacturer', $router?->manufacturer) }}"
                        class="input w-full"
                        required
                        @error('manufacturer') aria-invalid="true" @enderror
                    >
                    @error('manufacturer')
                        <p class="text-error text-sm">{{ $message }}</p>
                    @enderror
                </fieldset>

                <fieldset class="fieldset">
                    <legend class="fieldset-legend">{{ __('Model') }}</legend>
                    <input
                        type="text"
                        name="model"
                        value="{{ old('model', $router?->model) }}"
                        class="input w-full"
                        required
                        @error('model') aria-invalid="true" @enderror
                    >
                    @error('model')
                        <p class="text-error text-sm">{{ $message }}</p>
                    @enderror
                </fieldset>

                <fieldset class="fieldset">
                    <legend class="fieldset-legend">{{ __('Firmware version') }}</legend>
                    <input
                        type="text"
                        name="firmware_version"
                        value="{{ old('firmware_version', $router?->firmware_version) }}"
                        class="input w-full"
                        @error('firmware_version') aria-invalid="true" @enderror
                    >
                    @error('firmware_version')
                        <p class="text-error text-sm">{{ $message }}</p>
                    @enderror
                </fieldset>

                <fieldset class="fieldset">
                    <legend class="fieldset-legend">{{ __('Management status') }}</legend>
                    <select name="status" class="select w-full">
                        @foreach ($statuses as $status)
                            <option
                                value="{{ $status->value }}"
                                @selected(old('status', $router?->status?->value ?? \App\Enums\RouterStatus::Unknown->value) === $status->value)
                            >
                                {{ ucfirst($status->value) }}
                            </option>
                        @endforeach
                    </select>
                    @error('status')
                        <p class="text-error text-sm">{{ $message }}</p>
                    @enderror
                </fieldset>

                <div class="flex items-center gap-2 sm:col-span-2">
                    <button type="submit" class="btn btn-primary">
                        {{ $isEdit ? __('Save changes') : __('Assign router') }}
                    </button>
                    <a href="{{ route('admin.routers.index') }}" class="btn btn-ghost">{{ __('Cancel') }}</a>
                </div>
            </div>
        </form>
    </div>
@endsection
