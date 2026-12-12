<?php

namespace App\Services;

use App\Enums\RouterStatus;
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
            $device = $this->genieacs->getDevice($deviceId);
            $status = match ($device['online']) {
                true => RouterStatus::Online,
                false => RouterStatus::Offline,
                null => RouterStatus::Unknown,
            };

            if ($router->status !== $status) {
                $router->forceFill(['status' => $status->value])->save();
            }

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
            if ($router->status !== RouterStatus::Offline) {
                $router->forceFill(['status' => RouterStatus::Offline->value])->save();
            }

            return [
                'ssid' => null,
                'unavailableMessage' => __('The current Wi-Fi name is not available right now.'),
            ];
        }
    }

    public function __construct(private readonly GenieAcsService $genieacs) {}
}
