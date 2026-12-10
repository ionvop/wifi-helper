<?php

namespace App\Services\GenieACS;

use App\Services\GenieACS\Contracts\GenieAcsClient;

class MockGenieAcsClient implements GenieAcsClient
{
    /**
     * @return array{_id: string, _deviceId_: string, serialNumber: string}
     */
    public function getDevice(string $deviceId): array
    {
        return [
            '_id' => $deviceId,
            '_deviceId_' => $deviceId,
            'serialNumber' => 'DEMO-SERIAL-0001',
        ];
    }

    /**
     * @return array{ssid: string, passwordParameter: string}
     */
    public function getWifiSettings(string $deviceId): array
    {
        return [
            'ssid' => 'Demo-WiFi',
            'passwordParameter' => 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.KeyPassphrase',
        ];
    }

    /**
     * @param  array{ssid: string, passwordParameter: string}  $parameters
     * @return array{_id: string, device: string, status: string}
     */
    public function changeWifiSettings(string $deviceId, array $parameters): array
    {
        return [
            '_id' => 'mock-task-'.$deviceId,
            'device' => $deviceId,
            'status' => 'queued',
        ];
    }

    /**
     * @return array{_id: string, status: string, device: string}
     */
    public function getTask(string $taskId): array
    {
        return [
            '_id' => $taskId,
            'status' => 'done',
            'device' => 'mock-device-0001',
        ];
    }

    /**
     * @return array{_id: string, status: string, device: string}
     */
    public function retryTask(string $taskId): array
    {
        return [
            '_id' => $taskId,
            'status' => 'queued',
            'device' => 'mock-device-0001',
        ];
    }
}
