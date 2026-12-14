<?php

namespace App\Console\Commands;

use App\Enums\WifiRequestStatus;
use App\Models\WifiChangeRequest;
use App\Services\WifiConfigurationService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

#[Signature('wifi:sweep-stale-requests {--threshold-seconds= : Override the stale pending timeout in seconds}')]
#[Description('Mark stale pending Wi-Fi requests as timed out')]
class SweepStaleWifiRequests extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(WifiConfigurationService $configuration): int
    {
        $threshold = $this->thresholdSeconds();
        $cutoff = now()->subSeconds($threshold);

        $requests = WifiChangeRequest::query()
            ->where('status', WifiRequestStatus::Pending)
            ->whereNotNull('submitted_at')
            ->where('submitted_at', '<=', $cutoff)
            ->get();

        $timedOut = 0;

        foreach ($requests as $request) {
            if (! $configuration->markStalePendingTimedOut($request)) {
                continue;
            }

            $timedOut++;

            Log::warning('Stale Wi-Fi request timed out', [
                'wifi_change_request_id' => $request->id,
                'request_id' => (string) Str::uuid(),
            ]);
        }

        Log::info('Stale Wi-Fi requests swept', [
            'count' => $timedOut,
            'threshold_seconds' => $threshold,
        ]);

        $this->info("Timed out {$timedOut} stale pending Wi-Fi request(s).");

        return self::SUCCESS;
    }

    /**
     * Resolve the stale pending threshold in seconds.
     */
    private function thresholdSeconds(): int
    {
        $override = $this->option('threshold-seconds');

        if (is_numeric($override)) {
            return max(1, (int) $override);
        }

        $threshold = config('genieacs.stale_pending_timeout_seconds', 100);

        return is_numeric($threshold) ? max(1, (int) $threshold) : 100;
    }
}
