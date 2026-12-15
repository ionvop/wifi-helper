@extends('layouts.app')

@section('title', __('Previous changes').' - '.config('app.name', 'Wi-Fi Helper'))

@section('content')
    <div class="flex flex-col gap-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight sm:text-3xl">{{ __('Previous changes') }}</h1>
            <p class="mt-2 text-base text-base-content/70">{{ __("Here are the Wi-Fi changes you've made.") }}</p>
        </div>

        @if ($requests->isEmpty())
            <section class="card border border-base-300 bg-base-100 shadow-sm">
                <div class="card-body items-center text-center">
                    <h2 class="card-title">{{ __('No changes yet') }}</h2>
                    <p class="text-sm text-base-content/70">{{ __("You haven't changed your Wi-Fi yet.") }}</p>
                    <a href="{{ route('wifi.settings') }}" class="btn btn-primary mt-2">{{ __('Change your Wi-Fi') }}</a>
                </div>
            </section>
        @else
            <ul class="flex flex-col gap-3">
                @foreach ($requests as $request)
                    <li>
                        <a
                            href="{{ route('wifi.requests.status', $request) }}"
                            class="card border border-base-300 bg-base-100 shadow-sm transition hover:border-primary/40 hover:shadow-md"
                        >
                            <div class="card-body gap-3 p-4 sm:p-5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-sm font-medium">{{ $request->requested_ssid ?? '—' }}</span>
                                    <x-status-badge :status="$request->status" />
                                </div>
                                <p class="text-sm text-base-content/60">
                                    {{ __('Requested :time', ['time' => $request->submitted_at?->format('M j, Y g:i A') ?? $request->created_at?->format('M j, Y g:i A') ?? '—']) }}
                                </p>
                                @if ($request->completed_at !== null)
                                    <p class="text-sm text-base-content/60">
                                        {{ __('Finished :time', ['time' => $request->completed_at->format('M j, Y g:i A')]) }}
                                    </p>
                                @endif
                            </div>
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="mt-2">
                {{ $requests->links() }}
            </div>
        @endif

        <a href="{{ route('dashboard') }}" class="btn btn-ghost gap-2 self-start">
            <x-icon name="arrow-left" class="h-4 w-4" />
            {{ __('Back to home') }}
        </a>
    </div>
@endsection
