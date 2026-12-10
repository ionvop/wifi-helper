<?php

namespace App\Services\GenieACS;

use App\Exceptions\GenieAcsException;
use App\Services\GenieACS\Contracts\GenieAcsClient;

class MockGenieAcsClient implements GenieAcsClient
{
    private bool $deviceFound = true;

    private bool $wifiRetrievalSucceeds = true;

    private bool $routerOnline = true;

    private bool $connectionFails = false;

    private string $taskStatus = 'queued';

    private string $deviceId = 'mock-device-0001';

    private string $ssid = 'Demo-WiFi';

    private string $passwordParameter = 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.KeyPassphrase';

    private string $appliedPassword = '';

    /**
     * @return array{_id: string, _deviceId_: string, serialNumber: string, online: bool}
     */
    public function getDevice(string $deviceId): array
    {
        $this->assertConnected('getDevice');

        if (! $this->deviceFound) {
            throw new GenieAcsException('The router was not found.', ['operation' => 'getDevice', 'device_id' => $deviceId]);
        }

        if (! $this->routerOnline) {
            throw new GenieAcsException('The router is offline.', ['operation' => 'getDevice', 'device_id' => $deviceId, 'offline' => true]);
        }

        return [
            '_id' => $deviceId,
            '_deviceId_' => $deviceId,
            'serialNumber' => 'DEMO-SERIAL-0001',
            'online' => true,
        ];
    }

    /**
     * @return array{ssid: string, passwordParameter: string, password: string}
     */
    public function getWifiSettings(string $deviceId): array
    {
        $this->assertConnected('getWifiSettings');

        if (! $this->deviceFound) {
            throw new GenieAcsException('The router was not found.', ['operation' => 'getWifiSettings', 'device_id' => $deviceId]);
        }

        if (! $this->routerOnline) {
            throw new GenieAcsException('The router is offline.', ['operation' => 'getWifiSettings', 'device_id' => $deviceId, 'offline' => true]);
        }

        if (! $this->wifiRetrievalSucceeds) {
            throw new GenieAcsException('Wi-Fi parameters could not be retrieved.', [
                'operation' => 'getWifiSettings',
                'device_id' => $deviceId,
            ]);
        }

        return [
            'ssid' => $this->ssid,
            'passwordParameter' => $this->passwordParameter,
            'password' => $this->appliedPassword,
        ];
    }

    /**
     * @param  array{ssid: string, ssidParameter: string, passwordParameter: string, password: string}  $parameters
     * @return array{_id: string, device: string, status: string}
     */
    public function changeWifiSettings(string $deviceId, array $parameters): array
    {
        $this->assertConnected('changeWifiSettings');

        if (! $this->deviceFound) {
            throw new GenieAcsException('The router was not found.', ['operation' => 'changeWifiSettings', 'device_id' => $deviceId]);
        }

        if (! $this->routerOnline) {
            throw new GenieAcsException('The router is offline.', ['operation' => 'changeWifiSettings', 'device_id' => $deviceId, 'offline' => true]);
        }

        $this->ssid = $parameters['ssid'];
        $this->passwordParameter = $parameters['passwordParameter'];
        $this->appliedPassword = $parameters['password'];
        $this->deviceId = $deviceId;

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
        $this->assertConnected('getTask');

        return [
            '_id' => $taskId,
            'status' => $this->taskStatus,
            'device' => $this->deviceId,
        ];
    }

    /**
     * @return array{_id: string, status: string, device: string}
     */
    public function retryTask(string $taskId): array
    {
        $this->assertConnected('retryTask');

        $this->taskStatus = 'queued';

        return [
            '_id' => $taskId,
            'status' => $this->taskStatus,
            'device' => $this->deviceId,
        ];
    }

    public function withDeviceFound(): static
    {
        $this->deviceFound = true;

        return $this;
    }

    public function withMissingDevice(): static
    {
        $this->deviceFound = false;

        return $this;
    }

    public function withWifiRetrievalSuccess(): static
    {
        $this->wifiRetrievalSucceeds = true;

        return $this;
    }

    public function withWifiRetrievalFailure(): static
    {
        $this->wifiRetrievalSucceeds = false;

        return $this;
    }

    public function withTaskStatus(string $status): static
    {
        $this->taskStatus = $status;

        return $this;
    }

    public function withRouterOnline(): static
    {
        $this->routerOnline = true;

        return $this;
    }

    public function withRouterOffline(): static
    {
        $this->routerOnline = false;

        return $this;
    }

    public function withConnectionFailure(): static
    {
        $this->connectionFails = true;

        return $this;
    }

    public function withConnectionSuccess(): static
    {
        $this->connectionFails = false;

        return $this;
    }

    private function assertConnected(string $operation): void
    {
        if ($this->connectionFails) {
            throw new GenieAcsException('The router management service is unavailable.', [
                'operation' => $operation,
                'connection_failure' => true,
            ]);
        }
    }
}
