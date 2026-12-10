<?php

namespace App\Jobs;

use App\Enums\WifiRequestStatus;
use App\Models\WifiChangeRequest;
use App\Services\GenieACS\GenieAcsService;
use App\Services\RouterService;
use App\Services\WifiConfigurationService;
use App\Services\WifiPasswordReplayService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class ApplyWifiConfiguration implements ShouldBeUnique, ShouldQueue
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
        RouterService $routerService,
        WifiConfigurationService $configuration,
        WifiPasswordReplayService $passwordReplay,
    ): void {
        $request = WifiChangeRequest::with(['router', 'user'])->find($this->wifiChangeRequestId);

        if ($request === null || ! $request->status->isActive()) {
            return;
        }

        if ($request->status !== WifiRequestStatus::Pending || is_string($request->genieacs_task_id)) {
            return;
        }

        $router = $request->router()->first();
        $mapping = $router === null ? null : $routerService->resolveMapping($router);
        $password = $passwordReplay->consume($request);

        if ($router === null || $mapping === null || $password === null) {
            $configuration->markFailed($request, 'The Wi-Fi change could not be submitted. Please try again.');

            return;
        }

        $deviceId = $router->genieacs_device_id;

        if (! is_string($deviceId) || $deviceId === '') {
            $configuration->markFailed($request, 'The Wi-Fi change could not be submitted. Please try again.');

            return;
        }

        try {
            $task = $genieAcs->changeWifiSettings($deviceId, [
                'ssid' => $request->requested_ssid ?? '',
                'ssidParameter' => $mapping->ssid_parameter,
                'passwordParameter' => $mapping->password_parameter,
                'password' => $password,
            ]);
        } catch (Throwable $exception) {
            Log::error('Wi-Fi configuration submission failed', [
                'wifi_change_request_id' => $this->wifiChangeRequestId,
                'exception_type' => $exception::class,
            ]);

            $configuration->markFailed($request, 'The Wi-Fi change could not be submitted. Please try again.');

            return;
        }

        $taskId = $task['taskId'];

        if (! is_string($taskId) || $taskId === '') {
            $configuration->markFailed($request, 'The Wi-Fi change could not be submitted. Please try again.');

            return;
        }

        if (! $configuration->markProcessing($request, $taskId)) {
            return;
        }

        MonitorGenieAcsTask::dispatch($request->id);
    }

    /**
     * Handle a job failure without leaking credentials.
     */
    public function failed(?Throwable $exception): void
    {
        $request = WifiChangeRequest::find($this->wifiChangeRequestId);

        if ($request !== null && $request->status->isActive()) {
            app(WifiConfigurationService::class)->markFailed($request, 'The Wi-Fi change could not be submitted. Please try again.');
            app(WifiPasswordReplayService::class)->forget($request);
        }

        Log::error('Wi-Fi configuration submission job failed', [
            'wifi_change_request_id' => $this->wifiChangeRequestId,
            'exception_type' => $exception === null ? null : $exception::class,
        ]);
    }

    /**
     * Get the unique identifier for the job.
     */
    public function uniqueId(): string
    {
        return (string) $this->wifiChangeRequestId;
    }
}
