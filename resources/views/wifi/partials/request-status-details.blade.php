@props(['wifiChangeRequest'])

@php
    $status = $wifiChangeRequest->status;
    $isActive = $status->isActive();
    $isSuccessful = $status === \App\Enums\WifiRequestStatus::Successful;
    $isFailed = in_array($status, [\App\Enums\WifiRequestStatus::Failed, \App\Enums\WifiRequestStatus::TimedOut], true);
@endphp

<section class="card border border-base-300 bg-base-100 shadow-sm" data-status="{{ $status->value }}">
    <div class="card-body gap-5">
        <div class="flex flex-wrap items-center gap-3">
            <x-status-badge :status="$status" />
            @if ($isActive)
                <span class="loading loading-spinner loading-sm text-primary" aria-hidden="true"></span>
            @endif
        </div>

        <div>
            <h2 class="text-xl font-semibold tracking-tight">
                @if ($isSuccessful)
                    {{ __('All done!') }}
                @elseif ($isFailed)
                    {{ __('Something went wrong') }}
                @else
                    {{ __('Updating your Wi-Fi') }}
                @endif
            </h2>
            <p class="mt-2 text-sm text-base-content/70">{{ $status->customerDescription() }}</p>
        </div>

        <div class="rounded-box bg-base-200 p-4">
            <p class="text-sm text-base-content/60">{{ __('Wi-Fi name') }}</p>
            <p class="mt-1 text-lg font-semibold">{{ $wifiChangeRequest->requested_ssid ?? '—' }}</p>
        </div>

        <ul class="steps steps-vertical sm:steps-horizontal">
            <li class="step step-primary">{{ __('Request received') }}</li>
            <li @class(['step', 'step-primary' => $status !== \App\Enums\WifiRequestStatus::Pending])>{{ __('Updating your router') }}</li>
            <li @class(['step', 'step-primary' => $isSuccessful, 'step-error' => $isFailed])>{{ $isFailed ? __('Not completed') : __('Done') }}</li>
        </ul>

        @if ($isFailed)
            <div class="alert alert-error alert-soft" role="alert">
                <x-icon name="exclamation" class="h-5 w-5" />
                <span>{{ __("Please try again. If it still doesn't work, contact your internet provider.") }}</span>
            </div>
        @endif

        @if ($wifiChangeRequest->error_message !== null)
            <details class="collapse collapse-arrow border border-base-300">
                <summary class="collapse-title text-sm font-medium">{{ __('Technical details') }}</summary>
                <div class="collapse-content">
                    <p class="text-sm text-base-content/70">{{ $wifiChangeRequest->error_message }}</p>
                </div>
            </details>
        @endif

        <details class="collapse collapse-arrow border border-base-300">
            <summary class="collapse-title text-sm font-medium">{{ __('More details') }}</summary>
            <div class="collapse-content">
                <dl class="grid gap-3 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="text-base-content/60">{{ __('Reference number') }}</dt>
                        <dd class="mt-1 font-medium">#{{ $wifiChangeRequest->id }}</dd>
                    </div>
                    <div>
                        <dt class="text-base-content/60">{{ __('Requested') }}</dt>
                        <dd class="mt-1 font-medium">{{ $wifiChangeRequest->submitted_at?->format('Y-m-d H:i') ?? $wifiChangeRequest->created_at?->format('Y-m-d H:i') ?? '—' }}</dd>
                    </div>
                </dl>
            </div>
        </details>
    </div>
</section>
