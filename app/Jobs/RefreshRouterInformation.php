<?php

namespace App\Jobs;

use App\Enums\RouterStatus;
use App\Exceptions\GenieAcsException;
use App\Models\Router;
use App\Services\GenieACS\GenieAcsService;
use App\Services\RouterInformationService;
use App\Services\RouterService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class RefreshRouterInformation implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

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
    public function __construct(public readonly int $routerId, ?string $requestId = null)
    {
        $timeout = config('genieacs.job_timeout_seconds', 70);
        $this->timeout = is_numeric($timeout) ? max(1, (int) $timeout) : 70;
        $this->requestId = self::resolveRequestId($requestId);
    }

    /**
     * Execute the job.
     */
    public function handle(GenieAcsService $genieAcs, RouterService $routerService): void
    {
        $router = Router::find($this->routerId);

        if ($router === null) {
            return;
        }

        $deviceId = $router->genieacs_device_id;

        if (! is_string($deviceId) || trim($deviceId) === '') {
            $this->storeResult($router, [
                'ssid' => null,
                'unavailableMessage' => __('The current Wi-Fi name is not available for this router.'),
            ]);

            return;
        }

        try {
            $device = $genieAcs->getDevice($deviceId);
        } catch (GenieAcsException) {
            $this->storeResult($router, [
                'ssid' => null,
                'unavailableMessage' => __('The current Wi-Fi name is not available right now.'),
            ]);

            return;
        }

        $status = match ($device['online']) {
            true => RouterStatus::Online,
            false => RouterStatus::Offline,
            null => RouterStatus::Unknown,
        };

        if ($router->status !== $status) {
            $router->forceFill(['status' => $status->value])->save();
        }

        $mapping = $routerService->resolveMapping($router);

        if ($mapping === null) {
            $this->storeResult($router, [
                'ssid' => null,
                'unavailableMessage' => __('The current Wi-Fi name is not available right now.'),
            ]);

            return;
        }

        try {
            $settings = $genieAcs->getWifiSettings($deviceId, $mapping->ssid_parameter);
        } catch (GenieAcsException) {
            $this->storeResult($router, [
                'ssid' => null,
                'unavailableMessage' => __('The current Wi-Fi name is not available right now.'),
            ]);

            return;
        }

        $ssid = $settings['ssid'];

        if ($ssid === null || trim($ssid) === '') {
            $this->storeResult($router, [
                'ssid' => null,
                'unavailableMessage' => __('The current Wi-Fi name is not available right now.'),
            ]);

            return;
        }

        $this->storeResult($router, [
            'ssid' => $ssid,
            'unavailableMessage' => null,
        ]);
    }

    /**
     * Get the unique identifier for the job.
     */
    public function uniqueId(): string
    {
        return 'refresh-router-'.$this->routerId;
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
     * @param  array{ssid: string|null, unavailableMessage: string|null}  $result
     */
    private function storeResult(Router $router, array $result): void
    {
        $ttl = config('genieacs.router_info_cache_seconds', 60);
        $ttl = is_numeric($ttl) ? max(1, (int) $ttl) : 60;

        Cache::put(
            RouterInformationService::cacheKey($router->id),
            [...$result, 'fetched_at' => now()->getTimestamp()],
            max(60, $ttl * 10),
        );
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
