<?php

namespace App\Services\GenieACS;

use App\Services\GenieACS\Contracts\GenieAcsClient;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class GenieAcsApiClient implements GenieAcsClient
{
    /**
     * @return array<int, array<string, mixed>>
     */
    public function getDevices(): array
    {
        $response = $this->request()->get('/devices/')->throw()->json();

        if (! is_array($response)) {
            return [];
        }

        return array_values(array_filter($response, 'is_array'));
    }

    /**
     * @return array<string, mixed>
     */
    public function getDevice(string $deviceId): array
    {
        $response = $this->request()->get('/devices/', [
            'query' => json_encode(['_id' => $deviceId], JSON_THROW_ON_ERROR),
        ])->throw()->json();

        return $this->firstRecord($response);
    }

    /**
     * @return array{ssid: string|null}
     */
    public function getWifiSettings(string $deviceId, ?string $ssidParameter = null): array
    {
        $device = $this->getDevice($deviceId);
        $ssid = $ssidParameter !== null ? $this->extractParameter($device, $ssidParameter) : null;

        if ($ssid === null) {
            foreach (['ssid', 'SSID'] as $key) {
                $value = $device[$key] ?? null;

                if (is_string($value) && trim($value) !== '') {
                    $ssid = $value;

                    break;
                }
            }
        }

        if ($ssid === null) {
            foreach (['Device.WiFi.SSID.1.SSID', 'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.SSID'] as $path) {
                $ssid = $this->extractParameter($device, $path);

                if ($ssid !== null) {
                    break;
                }
            }
        }

        return ['ssid' => $ssid];
    }

    /**
     * @param  array{ssid: string, ssidParameter: string, passwordParameter: string, password: string}  $parameters
     * @return array{_id: string, device: string, status: string}
     */
    public function changeWifiSettings(string $deviceId, array $parameters): array
    {
        return $this->request()->post('/tasks/', [
            'device' => $deviceId,
            'name' => 'setParameterValues',
            'parameterValues' => [
                [$parameters['ssidParameter'], $parameters['ssid'], 'xsd:string'],
                [$parameters['passwordParameter'], $parameters['password'], 'xsd:string'],
            ],
        ])->throw()->json();
    }

    /**
     * @return array<string, mixed>
     */
    public function getTask(string $taskId): array
    {
        $response = $this->request()->get('/tasks/', [
            'query' => json_encode(['_id' => $taskId], JSON_THROW_ON_ERROR),
        ])->throw()->json();

        return $this->firstRecord($response);
    }

    /**
     * @return array<string, mixed>
     */
    public function retryTask(string $taskId): array
    {
        return $this->request()->post('/tasks/'.rawurlencode($taskId).'/retry')->throw()->json();
    }

    /**
     * @return array<string, mixed>
     */
    private function firstRecord(mixed $response): array
    {
        if (! is_array($response)) {
            return [];
        }

        if (array_is_list($response)) {
            $first = $response[0] ?? null;

            return is_array($first) ? $first : [];
        }

        return $response;
    }

    /**
     * @param  array<string, mixed>  $device
     */
    private function extractParameter(array $device, string $path): ?string
    {
        if ($path === '') {
            return null;
        }

        if (array_key_exists($path, $device)) {
            return $this->scalarString($device[$path]);
        }

        $current = $device;

        foreach (explode('.', $path) as $segment) {
            if (! is_array($current) || ! array_key_exists($segment, $current)) {
                return null;
            }

            $current = $current[$segment];
        }

        return $this->scalarString($current);
    }

    private function scalarString(mixed $value): ?string
    {
        if (is_string($value)) {
            return trim($value) === '' ? null : $value;
        }

        if (is_array($value)) {
            $inner = $value['_value'] ?? null;

            if (is_string($inner)) {
                return trim($inner) === '' ? null : $inner;
            }
        }

        return null;
    }

    private function request(): PendingRequest
    {
        $baseUrl = rtrim((string) config('genieacs.base_url'), '/');
        $port = (int) config('genieacs.nbi_port', 7557);

        if ($port > 0 && ! $this->baseUrlHasPort($baseUrl)) {
            $baseUrl .= ':'.$port;
        }

        $request = Http::baseUrl($baseUrl)
            ->connectTimeout((int) config('genieacs.connect_timeout', 10))
            ->timeout((int) config('genieacs.http_timeout_seconds', 60))
            ->acceptJson()
            ->asJson();

        $username = config('genieacs.username');
        $password = config('genieacs.password');

        if (is_string($username) && $username !== '' && is_string($password)) {
            $request->withBasicAuth($username, $password);
        }

        return $request;
    }

    private function baseUrlHasPort(string $baseUrl): bool
    {
        $host = parse_url($baseUrl, PHP_URL_HOST);

        if (! is_string($host)) {
            return false;
        }

        return parse_url($baseUrl, PHP_URL_PORT) !== null;
    }
}
