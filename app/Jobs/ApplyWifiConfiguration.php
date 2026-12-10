<?php

namespace App\Jobs;

use App\Models\WifiChangeRequest;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ApplyWifiConfiguration implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /**
     * The maximum number of attempts.
     */
    public int $tries = 4;

    /**
     * The delays between retries, in seconds.
     *
     * @var array<int, int>
     */
    public array $backoff = [10, 30, 60];

    /**
     * The maximum execution time, in seconds.
     */
    public int $timeout = 60;

    /**
     * Create a new job instance.
     */
    public function __construct(public readonly int $wifiChangeRequestId) {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $wifiChangeRequest = WifiChangeRequest::with(['router', 'user'])->find($this->wifiChangeRequestId);

        if ($wifiChangeRequest === null || ! $wifiChangeRequest->status->isActive()) {
            return;
        }
    }

    /**
     * Get the unique identifier for the job.
     */
    public function uniqueId(): string
    {
        return (string) $this->wifiChangeRequestId;
    }
}
