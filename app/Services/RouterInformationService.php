<?php

namespace App\Services;

use App\Jobs\RefreshRouterInformation;
use App\Models\Router;
use Illuminate\Support\Facades\Cache;

class RouterInformationService
{
    /**
     * Get the cache key for a router's information.
     */
    public static function cacheKey(int $routerId): string
    {
        return 'router-info:'.$routerId;
    }

    /**
     * @return array{ssid: string|null, unavailableMessage: string|null}
     */
    public function currentWifiSsid(Router $router): array
    {
        $deviceId = $router->genieacs_device_id;

        if (! is_string($deviceId) || trim($deviceId) === '') {
            return [
                'ssid' => null,
                'unavailableMessage' => __('The current Wi-Fi name is not available for this router.'),
            ];
        }

        $cached = Cache::get(self::cacheKey($router->id));

        if (is_array($cached) && $this->isFresh($cached)) {
            return $this->normalizeResult($cached);
        }

        RefreshRouterInformation::dispatch($router->id);

        $refreshed = Cache::get(self::cacheKey($router->id));

        if (is_array($refreshed)) {
            return $this->normalizeResult($refreshed);
        }

        if (is_array($cached)) {
            return $this->normalizeResult($cached);
        }

        return [
            'ssid' => null,
            'unavailableMessage' => __('We are checking your router. Please try again in a moment.'),
        ];
    }

    /**
     * @param  array<string, mixed>  $cached
     */
    private function isFresh(array $cached): bool
    {
        $ttl = config('genieacs.router_info_cache_seconds', 60);
        $ttl = is_numeric($ttl) ? max(1, (int) $ttl) : 60;
        $fetchedAt = $cached['fetched_at'] ?? null;

        if (! is_int($fetchedAt) && ! is_numeric($fetchedAt)) {
            return false;
        }

        return now()->getTimestamp() - (int) $fetchedAt < $ttl;
    }

    /**
     * @param  array<string, mixed>  $cached
     * @return array{ssid: string|null, unavailableMessage: string|null}
     */
    private function normalizeResult(array $cached): array
    {
        $ssid = $cached['ssid'] ?? null;
        $unavailableMessage = $cached['unavailableMessage'] ?? null;

        return [
            'ssid' => is_string($ssid) ? $ssid : null,
            'unavailableMessage' => is_string($unavailableMessage) ? $unavailableMessage : null,
        ];
    }
}
