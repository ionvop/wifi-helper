@extends('layouts.admin')

@section('title', ($mapping === null ? __('Create mapping') : __('Edit mapping')).' - '.config('app.name', 'Wi-Fi Helper'))

@section('content')
    @php
        $isEdit = $mapping !== null;
        $action = $isEdit ? route('admin.mappings.update', $mapping) : route('admin.mappings.store');
    @endphp

    <div class="flex flex-col gap-6">
        <div>
            <a href="{{ route('admin.mappings.index') }}" class="link link-hover text-sm text-base-content/60">
                {{ __('← Back to parameter mappings') }}
            </a>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight sm:text-3xl">
                {{ $isEdit ? __('Edit mapping') : __('Create mapping') }}
            </h1>
        </div>

        <form method="POST" action="{{ $action }}" class="card border border-base-300 bg-base-100 shadow-sm">
            @csrf
            @if ($isEdit)
                @method('PATCH')
            @endif

            <div class="card-body grid gap-4 sm:grid-cols-2">
                <fieldset class="fieldset">
                    <legend class="fieldset-legend">{{ __('Manufacturer') }}</legend>
                    <input
                        type="text"
                        name="manufacturer"
                        value="{{ old('manufacturer', $mapping?->manufacturer) }}"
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
                        value="{{ old('model', $mapping?->model) }}"
                        class="input w-full"
                        required
                        @error('model') aria-invalid="true" @enderror
                    >
                    @error('model')
                        <p class="text-error text-sm">{{ $message }}</p>
                    @enderror
                </fieldset>

                <fieldset class="fieldset">
                    <legend class="fieldset-legend">{{ __('Firmware version (optional)') }}</legend>
                    <input
                        type="text"
                        name="firmware_version"
                        value="{{ old('firmware_version', $mapping?->firmware_version) }}"
                        class="input w-full"
                        placeholder="{{ __('Leave blank to match all firmware') }}"
                        @error('firmware_version') aria-invalid="true" @enderror
                    >
                    @error('firmware_version')
                        <p class="text-error text-sm">{{ $message }}</p>
                    @enderror
                </fieldset>

                <fieldset class="fieldset">
                    <legend class="fieldset-legend">{{ __('Data model') }}</legend>
                    <select name="data_model" class="select w-full">
                        @foreach (['TR-098', 'TR-181'] as $dataModel)
                            <option
                                value="{{ $dataModel }}"
                                @selected(old('data_model', $mapping?->data_model ?? 'TR-181') === $dataModel)
                            >
                                {{ $dataModel }}
                            </option>
                        @endforeach
                    </select>
                    @error('data_model')
                        <p class="text-error text-sm">{{ $message }}</p>
                    @enderror
                </fieldset>

                <fieldset class="fieldset sm:col-span-2">
                    <legend class="fieldset-legend">{{ __('SSID parameter path') }}</legend>
                    <input
                        type="text"
                        name="ssid_parameter"
                        value="{{ old('ssid_parameter', $mapping?->ssid_parameter) }}"
                        class="input w-full font-mono text-sm"
                        required
                        @error('ssid_parameter') aria-invalid="true" @enderror
                    >
                    @error('ssid_parameter')
                        <p class="text-error text-sm">{{ $message }}</p>
                    @enderror
                </fieldset>

                <fieldset class="fieldset sm:col-span-2">
                    <legend class="fieldset-legend">{{ __('Password parameter path') }}</legend>
                    <input
                        type="text"
                        name="password_parameter"
                        value="{{ old('password_parameter', $mapping?->password_parameter) }}"
                        class="input w-full font-mono text-sm"
                        required
                        @error('password_parameter') aria-invalid="true" @enderror
                    >
                    @error('password_parameter')
                        <p class="text-error text-sm">{{ $message }}</p>
                    @enderror
                </fieldset>

                <fieldset class="fieldset">
                    <legend class="fieldset-legend">{{ __('SSID minimum length') }}</legend>
                    <input
                        type="number"
                        name="ssid_min_length"
                        min="1"
                        max="32"
                        value="{{ old('ssid_min_length', $mapping?->ssid_min_length ?? 1) }}"
                        class="input w-full"
                        required
                        @error('ssid_min_length') aria-invalid="true" @enderror
                    >
                    @error('ssid_min_length')
                        <p class="text-error text-sm">{{ $message }}</p>
                    @enderror
                </fieldset>

                <fieldset class="fieldset">
                    <legend class="fieldset-legend">{{ __('SSID maximum length') }}</legend>
                    <input
                        type="number"
                        name="ssid_max_length"
                        min="1"
                        max="32"
                        value="{{ old('ssid_max_length', $mapping?->ssid_max_length ?? 32) }}"
                        class="input w-full"
                        required
                        @error('ssid_max_length') aria-invalid="true" @enderror
                    >
                    @error('ssid_max_length')
                        <p class="text-error text-sm">{{ $message }}</p>
                    @enderror
                </fieldset>

                <fieldset class="fieldset sm:col-span-2">
                    <legend class="fieldset-legend">{{ __('SSID pattern (optional)') }}</legend>
                    <input
                        type="text"
                        name="ssid_pattern"
                        value="{{ old('ssid_pattern', $mapping?->ssid_pattern) }}"
                        class="input w-full font-mono text-sm"
                        placeholder="/^[A-Za-z0-9 ._-]+$/"
                        @error('ssid_pattern') aria-invalid="true" @enderror
                    >
                    @error('ssid_pattern')
                        <p class="text-error text-sm">{{ $message }}</p>
                    @enderror
                </fieldset>

                <fieldset class="fieldset">
                    <legend class="fieldset-legend">{{ __('Password minimum length') }}</legend>
                    <input
                        type="number"
                        name="password_min_length"
                        min="1"
                        max="63"
                        value="{{ old('password_min_length', $mapping?->password_min_length ?? 8) }}"
                        class="input w-full"
                        required
                        @error('password_min_length') aria-invalid="true" @enderror
                    >
                    @error('password_min_length')
                        <p class="text-error text-sm">{{ $message }}</p>
                    @enderror
                </fieldset>

                <fieldset class="fieldset">
                    <legend class="fieldset-legend">{{ __('Password maximum length') }}</legend>
                    <input
                        type="number"
                        name="password_max_length"
                        min="1"
                        max="63"
                        value="{{ old('password_max_length', $mapping?->password_max_length ?? 63) }}"
                        class="input w-full"
                        required
                        @error('password_max_length') aria-invalid="true" @enderror
                    >
                    @error('password_max_length')
                        <p class="text-error text-sm">{{ $message }}</p>
                    @enderror
                </fieldset>

                <fieldset class="fieldset sm:col-span-2">
                    <legend class="fieldset-legend">{{ __('Password pattern (optional)') }}</legend>
                    <input
                        type="text"
                        name="password_pattern"
                        value="{{ old('password_pattern', $mapping?->password_pattern) }}"
                        class="input w-full font-mono text-sm"
                        placeholder="/^[\x20-\x7E]+$/"
                        @error('password_pattern') aria-invalid="true" @enderror
                    >
                    @error('password_pattern')
                        <p class="text-error text-sm">{{ $message }}</p>
                    @enderror
                </fieldset>

                <fieldset class="fieldset sm:col-span-2">
                    <label class="label cursor-pointer justify-start gap-3">
                        <input
                            type="checkbox"
                            name="enabled"
                            value="1"
                            class="checkbox"
                            @checked(old('enabled', $mapping?->enabled ?? true))
                        >
                        <span class="label-text">{{ __('Enabled') }}</span>
                    </label>
                </fieldset>

                <div class="flex items-center gap-2 sm:col-span-2">
                    <button type="submit" class="btn btn-primary">
                        {{ $isEdit ? __('Save changes') : __('Create mapping') }}
                    </button>
                    <a href="{{ route('admin.mappings.index') }}" class="btn btn-ghost">{{ __('Cancel') }}</a>
                </div>
            </div>
        </form>
    </div>
@endsection
