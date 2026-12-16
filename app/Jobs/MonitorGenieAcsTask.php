<?php

namespace App\Jobs;

use App\Models\WifiChangeRequest;
use App\Services\GenieACS\GenieAcsFailureLogger;
use App\Services\GenieACS\GenieAcsService;
use App\Services\RouterService;
use App\Services\WifiConfigurationService;
use App\Services\WifiPasswordReplayService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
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
     * The correlation identifier used in failure logs.
     */
    public readonly string $requestId;

    /**
     * Create a new job instance.
     */
    public function __construct(public readonly int $wifiChangeRequestId, ?string $requestId = null)
    {
        $retryCount = config('genieacs.retry_count', 3);
        $this->tries = is_numeric($retryCount) ? max(1, (int) $retryCount + 1) : 4;

        $intervals = config('genieacs.retry_intervals_seconds', [10, 30, 60]);
        $this->backoff = is_array($intervals) ? array_values(array_map('intval', $intervals)) : [10, 30, 60];

        $timeout = config('genieacs.job_timeout_seconds', 70);
        $this->timeout = is_numeric($timeout) ? max(1, (int) $timeout) : 70;

        $this->requestId = self::resolveRequestId($requestId);
    }

    /**
     * Execute the job.
     */
    public function handle(
        GenieAcsService $genieAcs,
        WifiConfigurationService $configuration,
        WifiPasswordReplayService $passwordReplay,
        RouterService $routerService,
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
            $this->verifyAndComplete($request, $genieAcs, $configuration, $passwordReplay, $routerService);

            return;
        }

        $deadline = $request->submitted_at?->addSeconds($this->deadlineSeconds());

        if ($deadline !== null && now()->greaterThanOrEqualTo($deadline)) {
            $configuration->markTimedOut($request);
            $passwordReplay->forget($request);

            return;
        }

        $this->release($this->backoffForAttempt($this->attempts()));
    }

    /**
     * Verify the applied settings before marking the request successful.
     */
    private function verifyAndComplete(
        WifiChangeRequest $request,
        GenieAcsService $genieAcs,
        WifiConfigurationService $configuration,
        WifiPasswordReplayService $passwordReplay,
        RouterService $routerService,
    ): void {
        $router = $request->router()->first();
        $deviceId = $router?->genieacs_device_id;

        if ($router === null || ! is_string($deviceId) || $deviceId === '') {
            $configuration->markFailed($request, 'The Wi-Fi change could not be verified.');
            $passwordReplay->forget($request);

            return;
        }

        $mapping = $routerService->resolveMapping($router);

        if ($mapping === null) {
            $configuration->markFailed($request, 'The Wi-Fi change could not be verified. Please try again.');
            $passwordReplay->forget($request);

            return;
        }

        $settings = $genieAcs->getWifiSettings($deviceId, $mapping->ssid_parameter);

        if ($settings['ssid'] !== $request->requested_ssid) {
            $configuration->markFailed($request, 'The Wi-Fi change could not be verified. Please try again.');
            $passwordReplay->forget($request);

            return;
        }

        $configuration->markSuccessful($request);
        $passwordReplay->forget($request);
    }

    /**
     * Get the backoff delay for the current queue attempt.
     */
    private function backoffForAttempt(int $attempts): int
    {
        $index = max(0, $attempts - 1);

        return $this->backoff[min($index, count($this->backoff) - 1)] ?? 60;
    }

    /**
     * Get the task deadline in seconds, derived from the retry budget.
     */
    private function deadlineSeconds(): int
    {
        return max(array_sum($this->backoff), (int) config('genieacs.task_timeout_seconds', 60));
    }

    /**
     * Handle a job failure without leaking credentials.
     */
    public function failed(?Throwable $exception): void
    {
        $request = WifiChangeRequest::find($this->wifiChangeRequestId);

        if ($request !== null && $request->status->isActive()) {
            app(WifiConfigurationService::class)->markTimedOut($request);
            app(WifiPasswordReplayService::class)->forget($request);
        }

        app(GenieAcsFailureLogger::class)->log(
            'Wi-Fi configuration monitor failed',
            $exception ?? new \RuntimeException('Unknown failure'),
            [
                'wifi_change_request_id' => $this->wifiChangeRequestId,
                'request_id' => $this->requestId,
            ],
        );
    }

    /**
     * Get the unique identifier for the job.
     */
    public function uniqueId(): string
    {
        return 'monitor-'.$this->wifiChangeRequestId;
    }

    /**
     * Get the number of seconds the job remains unique.
     */
    public function uniqueFor(): int
    {
        $uniqueFor = config('genieacs.unique_for_seconds', 300);

        return is_numeric($uniqueFor) ? max(1, (int) $uniqueFor) : 300;
    }

    /**
     * Resolve a correlation identifier for the job.
     */
    private static function resolveRequestId(?string $requestId): string
    {
        if (is_string($requestId) && trim($requestId) !== '') {
            return $requestId;
        }

        $header = request()->headers->get('X-Request-ID');

        if (is_string($header) && trim($header) !== '') {
            return $header;
        }

        return (string) Str::uuid();
    }
}
