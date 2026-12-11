<?php

namespace App\Jobs;

use App\Enums\WifiRequestStatus;
use App\Models\WifiChangeRequest;
use App\Services\GenieACS\GenieAcsFailureLogger;
use App\Services\GenieACS\GenieAcsService;
use App\Services\WifiConfigurationService;
use App\Services\WifiPasswordReplayService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class MonitorGenieAcsTask implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    /**
     * The maximum number of attempts.
     */
    public int $tries;

    /**
     * The delays between retries, in seconds.
     *
     * @var array<int, int>
     */
    public array $backoff;

    /**
     * The maximum execution time, in seconds.
     */
    public int $timeout;

    /**
     * Create a new job instance.
     */
    public function __construct(public readonly int $wifiChangeRequestId)
    {
        $retryCount = config('genieacs.retry_count', 3);
        $this->tries = is_numeric($retryCount) ? max(1, (int) $retryCount + 1) : 4;

        $intervals = config('genieacs.retry_intervals_seconds', [10, 30, 60]);
        $this->backoff = is_array($intervals) ? array_values(array_map('intval', $intervals)) : [10, 30, 60];

        $timeout = config('genieacs.timeout_seconds', 60);
        $this->timeout = is_numeric($timeout) ? max(1, (int) $timeout) : 60;
    }

    /**
     * Execute the job.
     */
    public function handle(
        GenieAcsService $genieAcs,
        WifiConfigurationService $configuration,
        WifiPasswordReplayService $passwordReplay,
    ): void {
        $request = WifiChangeRequest::with(['router', 'user'])->find($this->wifiChangeRequestId);

        if ($request === null || ! $request->status->isActive()) {
            return;
        }

        $taskId = $request->genieacs_task_id;

        if (! is_string($taskId) || $taskId === '') {
            $configuration->markFailed($request, 'The Wi-Fi change could not be monitored.');

            return;
        }

        $deadline = $request->submitted_at?->addSeconds((int) config('genieacs.timeout_seconds', 60));

        if ($deadline !== null && now()->greaterThanOrEqualTo($deadline)) {
            $configuration->markTimedOut($request);
            $passwordReplay->forget($request);

            return;
        }

        $task = $genieAcs->getTask($taskId);

        if ($task['status'] === 'failed') {
            $configuration->markFailed($request, 'The Wi-Fi change could not be applied. Please try again.');
            $passwordReplay->forget($request);

            return;
        }

        if ($task['status'] === 'timed_out') {
            $configuration->markTimedOut($request);
            $passwordReplay->forget($request);

            return;
        }

        if ($task['status'] === 'done') {
            $this->verifyAndComplete($request, $genieAcs, $configuration, $passwordReplay);

            return;
        }

        $configuration->recordAttempt($request, WifiRequestStatus::Processing);

        if ($this->job !== null && $this->job->attempts() >= $this->tries) {
            $configuration->markTimedOut($request);
            $passwordReplay->forget($request);

            return;
        }

        $this->release($this->backoffForAttempt());
    }

    /**
     * Verify the applied settings before marking the request successful.
     */
    private function verifyAndComplete(
        WifiChangeRequest $request,
        GenieAcsService $genieAcs,
        WifiConfigurationService $configuration,
        WifiPasswordReplayService $passwordReplay,
    ): void {
        $deviceId = $request->router()->value('genieacs_device_id');

        if (! is_string($deviceId) || $deviceId === '') {
            $configuration->markFailed($request, 'The Wi-Fi change could not be verified.');
            $passwordReplay->forget($request);

            return;
        }

        $settings = $genieAcs->getWifiSettings($deviceId);

        if ($settings['ssid'] !== $request->requested_ssid) {
            $configuration->markFailed($request, 'The Wi-Fi change could not be verified. Please try again.');
            $passwordReplay->forget($request);

            return;
        }

        $configuration->markSuccessful($request);
        $passwordReplay->forget($request);
    }

    /**
     * Get the backoff delay for the current attempt.
     */
    private function backoffForAttempt(): int
    {
        $index = max(0, ($this->job?->attempts() ?? 1) - 1);

        return $this->backoff[min($index, count($this->backoff) - 1)] ?? 60;
    }

    /**
     * Handle a job failure without leaking credentials.
     */
    public function failed(?Throwable $exception): void
    {
        $request = WifiChangeRequest::find($this->wifiChangeRequestId);

        if ($request !== null && $request->status->isActive()) {
            app(WifiConfigurationService::class)->markFailed($request, 'The Wi-Fi change could not be applied. Please try again.');
            app(WifiPasswordReplayService::class)->forget($request);
        }

        app(GenieAcsFailureLogger::class)->log(
            'Wi-Fi configuration monitor failed',
            $exception ?? new \RuntimeException('Unknown failure'),
            ['wifi_change_request_id' => $this->wifiChangeRequestId],
        );
    }

    /**
     * Get the unique identifier for the job.
     */
    public function uniqueId(): string
    {
        return 'monitor-'.$this->wifiChangeRequestId;
    }
}
