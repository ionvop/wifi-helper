@props(['request'])

@php
    use App\Enums\WifiRequestStatus;
@endphp

<section class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
    <h2 class="text-lg font-semibold">{{ __('Most recent configuration request') }}</h2>

    @if ($request === null)
        <p class="mt-4 text-sm text-slate-600 dark:text-slate-400">
            {{ __('No configuration requests yet.') }}
        </p>
    @else
        <dl class="mt-4 grid gap-4 sm:grid-cols-2">
            <div>
                <dt class="text-sm text-slate-500 dark:text-slate-400">{{ __('Requested Wi-Fi name') }}</dt>
                <dd class="mt-1 text-sm font-medium">{{ $request->requested_ssid ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-slate-500 dark:text-slate-400">{{ __('Status') }}</dt>
                <dd class="mt-1 text-sm font-medium">{{ $request->status->label() }}</dd>
            </div>
            <div>
                <dt class="text-sm text-slate-500 dark:text-slate-400">{{ __('Submitted') }}</dt>
                <dd class="mt-1 text-sm font-medium">{{ $request->submitted_at?->format('Y-m-d H:i') ?? $request->created_at?->format('Y-m-d H:i') ?? '—' }}</dd>
            </div>
            <div>
                <dt class="text-sm text-slate-500 dark:text-slate-400">{{ __('Router') }}</dt>
                <dd class="mt-1 text-sm font-medium">{{ $request->router?->model ?? '—' }}</dd>
            </div>
        </dl>
    @endif

    {{ $slot }}
</section>
