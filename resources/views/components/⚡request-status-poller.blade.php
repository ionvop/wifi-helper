<?php

use App\Models\WifiChangeRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component
{
    /**
     * The columns that are safe to expose to customers.
     *
     * @var list<string>
     */
    private const SAFE_COLUMNS = [
        'id',
        'router_id',
        'user_id',
        'requested_ssid',
        'status',
        'error_message',
        'submitted_at',
        'completed_at',
        'created_at',
        'updated_at',
    ];

    public int $wifiChangeRequestId;

    public ?int $userId = null;

    public ?WifiChangeRequest $wifiChangeRequest = null;

    public function mount(int $wifiChangeRequestId): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $this->userId = $user->id;
        $this->wifiChangeRequest = WifiChangeRequest::forUser($this->userId)
            ->select(self::SAFE_COLUMNS)
            ->findOrFail($wifiChangeRequestId);
    }

    public function refreshStatus(): void
    {
        if ($this->userId === null) {
            return;
        }

        $this->wifiChangeRequest = WifiChangeRequest::forUser($this->userId)
            ->select(self::SAFE_COLUMNS)
            ->findOrFail($this->wifiChangeRequestId);
    }

    public function render(): View
    {
        return view('livewire.request-status-poller', [
            'wifiChangeRequest' => $this->wifiChangeRequest,
        ]);
    }
};
?>

<div @if ($wifiChangeRequest?->status?->isActive()) wire:poll.3000ms="refreshStatus" @endif>
    @if ($wifiChangeRequest === null)
        <p class="mt-6 text-sm text-slate-600 dark:text-slate-400" role="status">
            {{ __('This request is no longer available.') }}
        </p>
    @else
        @include('wifi.partials.request-status-details', ['wifiChangeRequest' => $wifiChangeRequest])

        @if ($wifiChangeRequest->status->isActive())
            <p class="mt-4 text-sm text-slate-600 dark:text-slate-400" role="status">
                {{ __('We are checking for updates automatically.') }}
            </p>
        @endif
    @endif
</div>
