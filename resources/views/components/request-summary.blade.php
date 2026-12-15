@props(['request'])

<section class="card border border-base-300 bg-base-100 shadow-sm">
    <div class="card-body">
        <h2 class="card-title text-base">{{ __('Your most recent change') }}</h2>

        @if ($request === null)
            <p class="text-sm text-base-content/70">{{ __('You have not changed your Wi-Fi yet.') }}</p>
        @else
            <div class="flex flex-wrap items-center gap-3">
                <x-status-badge :status="$request->status" />
                <span class="text-sm font-medium">{{ $request->requested_ssid ?? '—' }}</span>
            </div>
            <p class="mt-2 text-sm text-base-content/60">
                {{ __('Requested :time', ['time' => $request->submitted_at?->diffForHumans() ?? $request->created_at?->diffForHumans() ?? '—']) }}
            </p>
            <p class="mt-2 text-sm text-base-content/70">{{ $request->status->customerDescription() }}</p>
        @endif

        {{ $slot }}
    </div>
</section>
