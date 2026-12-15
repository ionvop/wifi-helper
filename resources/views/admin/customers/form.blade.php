@extends('layouts.admin')

@section('title', ($customer === null ? __('Create customer') : __('Edit customer')).' - '.config('app.name', 'Wi-Fi Helper'))

@section('content')
    @php
        $isEdit = $customer !== null;
        $action = $isEdit ? route('admin.customers.update', $customer) : route('admin.customers.store');
    @endphp

    <div class="flex flex-col gap-6">
        <div>
            <a href="{{ route('admin.customers.index') }}" class="link link-hover text-sm text-base-content/60">
                {{ __('← Back to customers') }}
            </a>
            <h1 class="mt-1 text-2xl font-semibold tracking-tight sm:text-3xl">
                {{ $isEdit ? __('Edit customer') : __('Create customer') }}
            </h1>
        </div>

        <form method="POST" action="{{ $action }}" class="card border border-base-300 bg-base-100 shadow-sm">
            @csrf
            @if ($isEdit)
                @method('PATCH')
            @endif

            <div class="card-body grid gap-4 sm:grid-cols-2">
                <fieldset class="fieldset">
                    <legend class="fieldset-legend">{{ __('Name') }}</legend>
                    <input
                        type="text"
                        name="name"
                        value="{{ old('name', $customer?->name) }}"
                        class="input w-full"
                        required
                        @error('name') aria-invalid="true" @enderror
                    >
                    @error('name')
                        <p class="text-error text-sm">{{ $message }}</p>
                    @enderror
                </fieldset>

                <fieldset class="fieldset">
                    <legend class="fieldset-legend">{{ __('Email') }}</legend>
                    <input
                        type="email"
                        name="email"
                        value="{{ old('email', $customer?->email) }}"
                        class="input w-full"
                        required
                        @error('email') aria-invalid="true" @enderror
                    >
                    @error('email')
                        <p class="text-error text-sm">{{ $message }}</p>
                    @enderror
                </fieldset>

                <fieldset class="fieldset">
                    <legend class="fieldset-legend">{{ __('Username') }}</legend>
                    <input
                        type="text"
                        name="username"
                        value="{{ old('username', $customer?->username) }}"
                        class="input w-full"
                        required
                        @error('username') aria-invalid="true" @enderror
                    >
                    @error('username')
                        <p class="text-error text-sm">{{ $message }}</p>
                    @enderror
                </fieldset>

                <fieldset class="fieldset">
                    <legend class="fieldset-legend">{{ __('ISP customer ID') }}</legend>
                    <input
                        type="text"
                        name="isp_customer_id"
                        value="{{ old('isp_customer_id', $customer?->isp_customer_id) }}"
                        class="input w-full"
                        required
                        @error('isp_customer_id') aria-invalid="true" @enderror
                    >
                    @error('isp_customer_id')
                        <p class="text-error text-sm">{{ $message }}</p>
                    @enderror
                </fieldset>

                <fieldset class="fieldset">
                    <legend class="fieldset-legend">{{ __('Status') }}</legend>
                    <select name="status" class="select w-full">
                        @foreach ($statuses as $status)
                            <option
                                value="{{ $status->value }}"
                                @selected(old('status', $customer?->status?->value ?? \App\Enums\AccountStatus::Active->value) === $status->value)
                            >
                                {{ ucfirst($status->value) }}
                            </option>
                        @endforeach
                    </select>
                    @error('status')
                        <p class="text-error text-sm">{{ $message }}</p>
                    @enderror
                </fieldset>

                @unless ($isEdit)
                    <fieldset class="fieldset">
                        <legend class="fieldset-legend">{{ __('Temporary password') }}</legend>
                        <input
                            type="password"
                            name="password"
                            class="input w-full"
                            autocomplete="new-password"
                            required
                            @error('password') aria-invalid="true" @enderror
                        >
                        @error('password')
                            <p class="text-error text-sm">{{ $message }}</p>
                        @enderror
                    </fieldset>

                    <fieldset class="fieldset">
                        <legend class="fieldset-legend">{{ __('Confirm password') }}</legend>
                        <input
                            type="password"
                            name="password_confirmation"
                            class="input w-full"
                            autocomplete="new-password"
                            required
                        >
                    </fieldset>
                @endunless

                <div class="flex items-center gap-2 sm:col-span-2">
                    <button type="submit" class="btn btn-primary">
                        {{ $isEdit ? __('Save changes') : __('Create customer') }}
                    </button>
                    <a href="{{ route('admin.customers.index') }}" class="btn btn-ghost">{{ __('Cancel') }}</a>
                </div>
            </div>
        </form>

        @if ($isEdit)
            <form method="POST" action="{{ route('admin.customers.password', $customer) }}" class="card border border-base-300 bg-base-100 shadow-sm">
                @csrf
                @method('PATCH')

                <div class="card-body gap-4">
                    <div>
                        <h2 class="card-title text-base">{{ __('Reset password') }}</h2>
                        <p class="text-sm text-base-content/70">
                            {{ __('Set a new temporary password. The password is never displayed again or written to the audit log.') }}
                        </p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <fieldset class="fieldset">
                            <legend class="fieldset-legend">{{ __('New password') }}</legend>
                            <input
                                type="password"
                                name="password"
                                class="input w-full"
                                autocomplete="new-password"
                                required
                                @error('password') aria-invalid="true" @enderror
                            >
                            @error('password')
                                <p class="text-error text-sm">{{ $message }}</p>
                            @enderror
                        </fieldset>

                        <fieldset class="fieldset">
                            <legend class="fieldset-legend">{{ __('Confirm new password') }}</legend>
                            <input
                                type="password"
                                name="password_confirmation"
                                class="input w-full"
                                autocomplete="new-password"
                                required
                            >
                        </fieldset>
                    </div>

                    <div>
                        <button type="submit" class="btn btn-warning">{{ __('Reset password') }}</button>
                    </div>
                </div>
            </form>
        @endif
    </div>
@endsection
