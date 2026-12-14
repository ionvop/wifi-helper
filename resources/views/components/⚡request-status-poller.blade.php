<?php

use App\Models\WifiChangeRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

new class extends Component
{
    public int $wifiChangeRequestId;

    public ?int $userId = null;

    public ?WifiChangeRequest $wifiChangeRequest = null;

    public function mount(int $wifiChangeRequestId): void
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $this->userId = $user->id;
        $this->wifiChangeRequest = WifiChangeRequest::forUser($this->userId)
            ->select(WifiChangeRequest::SAFE_COLUMNS)
            ->findOrFail($wifiChangeRequestId);
    }

    public function refreshStatus(): void
    {
        if ($this->userId === null) {
            return;
        }

        $this->wifiChangeRequest = WifiChangeRequest::forUser($this->userId)
            ->select(WifiChangeRequest::SAFE_COLUMNS)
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
