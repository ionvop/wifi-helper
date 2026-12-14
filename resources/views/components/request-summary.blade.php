@props(['request'])

<section class="card border border-base-300 bg-base-100 shadow-sm">
    <div class="card-body">
        <h2 class="card-title">{{ __('Most recent configuration request') }}</h2>

        @if ($request === null)
            <p class="mt-2 text-sm text-base-content/60">
                {{ __('No configuration requests yet.') }}
            </p>
        @else
            <dl class="mt-2 grid gap-4 sm:grid-cols-2">
                <div>
                    <dt class="text-sm text-base-content/60">{{ __('Requested Wi-Fi name') }}</dt>
                    <dd class="mt-1 text-sm font-medium">{{ $request->requested_ssid ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-base-content/60">{{ __('Status') }}</dt>
                    <dd class="mt-1 text-sm font-medium">{{ $request->status->label() }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-base-content/60">{{ __('Submitted') }}</dt>
                    <dd class="mt-1 text-sm font-medium">{{ $request->submitted_at?->format('Y-m-d H:i') ?? $request->created_at?->format('Y-m-d H:i') ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-base-content/60">{{ __('Router') }}</dt>
                    <dd class="mt-1 text-sm font-medium">{{ $request->router?->model ?? '—' }}</dd>
                </div>
            </dl>
        @endif

        {{ $slot }}
    </div>
</section>
