@extends('layouts.app')

@section('title', __('Configuration history').' - '.config('app.name', 'Laravel'))

@section('content')
    <div class="card mx-auto w-full max-w-3xl border border-base-300 bg-base-100 shadow-sm">
        <div class="card-body">
            <h1 class="text-2xl font-semibold tracking-tight">{{ __('Configuration history') }}</h1>
            @if ($requests->isEmpty())
                <p class="mt-6 text-sm text-base-content/60" role="status">
                    {{ __('No configuration requests yet.') }}
                </p>
            @else
                <div class="mt-6 overflow-x-auto">
                    <table class="table table-zebra w-full text-sm">
                        <thead>
                            <tr>
                                <th scope="col">{{ __('Requested') }}</th>
                                <th scope="col">{{ __('Requested Wi-Fi name') }}</th>
                                <th scope="col">{{ __('Status') }}</th>
                                <th scope="col">{{ __('Completed') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($requests as $request)
                                <tr>
                                    <td>{{ $request->submitted_at?->format('Y-m-d H:i') ?? $request->created_at?->format('Y-m-d H:i') ?? '—' }}</td>
                                    <td>
                                        <a href="{{ route('wifi.requests.status', $request) }}" class="link link-primary font-medium">
                                            {{ $request->requested_ssid ?? '—' }}
                                        </a>
                                    </td>
                                    <td><span class="badge badge-outline">{{ $request->status->label() }}</span></td>
                                    <td>{{ $request->completed_at?->format('Y-m-d H:i') ?? '—' }}</td>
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
                <a href="{{ route('dashboard') }}" class="link link-primary font-medium">{{ __('Back to dashboard') }}</a>
            </p>
        </div>
    </div>
@endsection
