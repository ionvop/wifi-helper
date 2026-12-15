@extends('layouts.admin')

@section('title', __('Audit log').' - '.config('app.name', 'Wi-Fi Helper'))

@section('content')
    <div class="flex flex-col gap-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">{{ __('Audit log') }}</h1>
            <p class="mt-2 text-base text-base-content/70">
                {{ __('Administrative actions, newest first. Passwords and credentials are never recorded.') }}
            </p>
        </div>

        <form method="GET" action="{{ route('admin.audit-logs.index') }}" class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <fieldset class="fieldset">
                    <legend class="fieldset-legend">{{ __('Administrator') }}</legend>
                    <select name="admin_user_id" class="select w-full">
                        <option value="">{{ __('Any administrator') }}</option>
                        @foreach ($admins as $admin)
                            <option value="{{ $admin->id }}" @selected((string) ($filters['admin_user_id'] ?? '') === (string) $admin->id)>
                                {{ $admin->name }}
                            </option>
                        @endforeach
                    </select>
                </fieldset>

                <fieldset class="fieldset">
                    <legend class="fieldset-legend">{{ __('Action') }}</legend>
                    <input
                        type="search"
                        name="action"
                        value="{{ $filters['action'] ?? '' }}"
                        class="input w-full"
                        placeholder="{{ __('e.g. customer.updated') }}"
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

                <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-4">
                    <button type="submit" class="btn btn-primary">{{ __('Filter') }}</button>
                    <a href="{{ route('admin.audit-logs.index') }}" class="btn btn-ghost">{{ __('Reset') }}</a>
                </div>
            </div>
        </form>

        <section class="card border border-base-300 bg-base-100 shadow-sm">
            <div class="card-body gap-4">
                @if ($logs->isEmpty())
                    <p class="text-sm text-base-content/70">{{ __('No audit entries match these filters.') }}</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>{{ __('Timestamp') }}</th>
                                    <th>{{ __('Administrator') }}</th>
                                    <th>{{ __('Action') }}</th>
                                    <th>{{ __('Affected record') }}</th>
                                    <th>{{ __('Source IP') }}</th>
                                    <th>{{ __('Details') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($logs as $log)
                                    <tr>
                                        <td class="whitespace-nowrap">{{ $log->created_at?->format('M j, Y g:i A') ?? '—' }}</td>
                                        <td>{{ $log->admin?->name ?? '—' }}</td>
                                        <td class="font-mono text-xs">{{ $log->action }}</td>
                                        <td class="text-xs">
                                            {{ $log->auditable_type ?? '—' }}
                                            @if ($log->auditable_id !== null)
                                                #{{ $log->auditable_id }}
                                            @endif
                                        </td>
                                        <td>{{ $log->ip_address ?? '—' }}</td>
                                        <td>
                                            @if (empty($log->changes))
                                                <span class="text-base-content/50">—</span>
                                            @else
                                                <details>
                                                    <summary class="cursor-pointer text-sm link link-hover">{{ __('View changes') }}</summary>
                                                    <pre class="mt-2 max-w-xl overflow-x-auto rounded-box bg-base-200 p-3 text-xs">{{ json_encode($log->changes, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
                                                </details>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-2">
                        {{ $logs->links() }}
                    </div>
                @endif
            </div>
        </section>
    </div>
@endsection
