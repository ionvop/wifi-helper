@props(['status'])

@php
    $tone = match ($status) {
        \App\Enums\WifiRequestStatus::Pending => 'badge-info',
        \App\Enums\WifiRequestStatus::Processing => 'badge-warning',
        \App\Enums\WifiRequestStatus::Successful => 'badge-success',
        \App\Enums\WifiRequestStatus::Failed => 'badge-error',
        \App\Enums\WifiRequestStatus::TimedOut => 'badge-warning',
    };
@endphp

<span {{ $attributes->class(['badge badge-soft', $tone]) }} data-status="{{ $status->value }}">
    {{ $status->customerLabel() }}
</span>
