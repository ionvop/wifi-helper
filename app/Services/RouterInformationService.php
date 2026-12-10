<?php

namespace App\Services;

use App\Models\Router;
use App\Services\GenieACS\GenieAcsService;
use Throwable;

class RouterInformationService
{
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

        try {
            $settings = $this->genieacs->getWifiSettings($deviceId);
            $ssid = $settings['ssid'];

            if ($ssid === null || trim($ssid) === '') {
                return [
                    'ssid' => null,
                    'unavailableMessage' => __('The current Wi-Fi name is not available right now.'),
                ];
            }

            return [
                'ssid' => $ssid,
                'unavailableMessage' => null,
            ];
        } catch (Throwable) {
            return [
                'ssid' => null,
                'unavailableMessage' => __('The current Wi-Fi name is not available right now.'),
            ];
        }
    }

    public function __construct(private readonly GenieAcsService $genieacs) {}
}
