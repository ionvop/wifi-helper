@extends('layouts.admin')

@section('title', __('Customers').' - '.config('app.name', 'Wi-Fi Helper'))

@section('content')
    <div class="flex flex-col gap-6">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">{{ __('Customers') }}</h1>
                <p class="mt-2 text-base text-base-content/70">{{ __('Customer accounts only. Administrators are provisioned separately.') }}</p>
            </div>
            <a href="{{ route('admin.customers.create') }}" class="btn btn-primary">{{ __('Create customer') }}</a>
        </div>

        <form method="GET" action="{{ route('admin.customers.index') }}" class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body grid gap-4 sm:grid-cols-3">
                <fieldset class="fieldset sm:col-span-2">
                    <legend class="fieldset-legend">{{ __('Search') }}</legend>
                    <input
                        type="search"
                        name="q"
                        value="{{ $filters['q'] ?? '' }}"
                        class="input w-full"
                        placeholder="{{ __('Name, email, username, or ISP customer ID') }}"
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
                    <a href="{{ route('admin.customers.index') }}" class="btn btn-ghost">{{ __('Reset') }}</a>
                </div>
            </div>
        </form>

        <section class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body gap-4">
                @if ($customers->isEmpty())
                    <p class="text-sm text-base-content/70">{{ __('No customers match these filters.') }}</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>{{ __('Name') }}</th>
                                    <th>{{ __('Username') }}</th>
                                    <th>{{ __('Email') }}</th>
                                    <th>{{ __('ISP customer ID') }}</th>
                                    <th>{{ __('Status') }}</th>
                                    <th class="text-right">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($customers as $customer)
                                    <tr>
                                        <td class="font-medium">{{ $customer->name }}</td>
                                        <td>{{ $customer->username ?? '—' }}</td>
                                        <td>{{ $customer->email }}</td>
                                        <td>{{ $customer->isp_customer_id ?? '—' }}</td>
                                        <td>
                                            <span @class([
                                                'badge badge-soft',
                                                'badge-success' => $customer->status === \App\Enums\AccountStatus::Active,
                                                'badge-error' => $customer->status === \App\Enums\AccountStatus::Suspended,
                                                'badge-ghost' => $customer->status === \App\Enums\AccountStatus::Inactive,
                                            ])>
                                                {{ $customer->status?->value ? ucfirst($customer->status->value) : 'Unknown' }}
                                            </span>
                                        </td>
                                        <td>
                                            <div class="flex justify-end gap-2">
                                                <a href="{{ route('admin.customers.edit', $customer) }}" class="btn btn-ghost btn-xs">
                                                    {{ __('Edit') }}
                                                </a>

                                                @if ($customer->status === \App\Enums\AccountStatus::Active)
                                                    <form method="POST" action="{{ route('admin.customers.status', $customer) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="status" value="{{ \App\Enums\AccountStatus::Suspended->value }}">
                                                        <button type="submit" class="btn btn-warning btn-xs">{{ __('Suspend') }}</button>
                                                    </form>
                                                @else
                                                    <form method="POST" action="{{ route('admin.customers.status', $customer) }}">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="status" value="{{ \App\Enums\AccountStatus::Active->value }}">
                                                        <button type="submit" class="btn btn-success btn-xs">{{ __('Reactivate') }}</button>
                                                    </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-2">
                        {{ $customers->links() }}
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection
