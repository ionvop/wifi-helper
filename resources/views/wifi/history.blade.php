@extends('layouts.app')

@section('title', __('Configuration history').' - '.config('app.name', 'Laravel'))

@section('content')
    <div class="mx-auto w-full max-w-3xl rounded-xl border border-slate-200 bg-white p-8 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <h1 class="text-2xl font-semibold tracking-tight">{{ __('Configuration history') }}</h1>
        @if ($requests->isEmpty())
            <p class="mt-6 text-sm text-slate-600 dark:text-slate-400" role="status">
                {{ __('No configuration requests yet.') }}
            </p>
        @else
            <div class="mt-6 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200 text-slate-500 dark:border-slate-800 dark:text-slate-400">
                        <tr>
                            <th scope="col" class="py-3 pr-4 font-medium">{{ __('Requested') }}</th>
                            <th scope="col" class="py-3 pr-4 font-medium">{{ __('Requested Wi-Fi name') }}</th>
                            <th scope="col" class="py-3 pr-4 font-medium">{{ __('Status') }}</th>
                            <th scope="col" class="py-3 font-medium">{{ __('Completed') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @foreach ($requests as $request)
                            <tr wire:key="request-{{ $request->id }}">
                                <td class="py-3 pr-4">{{ $request->submitted_at?->format('Y-m-d H:i') ?? $request->created_at?->format('Y-m-d H:i') ?? '—' }}</td>
                                <td class="py-3 pr-4">
                                    <a href="{{ route('wifi.requests.status', $request) }}" class="font-medium text-slate-900 underline dark:text-slate-100">
                                        {{ $request->requested_ssid ?? '—' }}
                                    </a>
                                </td>
                                <td class="py-3 pr-4">{{ $request->status->label() }}</td>
                                <td class="py-3">{{ $request->completed_at?->format('Y-m-d H:i') ?? '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-6">
                {{ $requests->links() }}
            </div>
        @endif

        <p class="mt-6 text-sm">
            <a href="{{ route('dashboard') }}" class="font-medium text-slate-900 underline dark:text-slate-100">{{ __('Back to dashboard') }}</a>
        </p>
    </div>
@endsection
