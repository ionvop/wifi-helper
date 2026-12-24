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
        $response = $this->request()->get('/devices/', [
            'projection' => '_id,_lastInform,_deviceId',
        ])->throw()->json();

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

        return [
            'ssid' => $ssidParameter !== null ? $this->extractParameter($device, $ssidParameter) : null,
        ];
    }

    /**
     * @param  array{ssid: string, ssidParameter: string, passwordParameter: string, password: string, uniqueKey?: string}  $parameters
     * @return array<string, mixed>
     */
    public function changeWifiSettings(string $deviceId, array $parameters): array
    {
        $task = [
            'name' => 'setParameterValues',
            'parameterValues' => [
                [$parameters['ssidParameter'], $parameters['ssid'], 'xsd:string'],
                [$parameters['passwordParameter'], $parameters['password'], 'xsd:string'],
            ],
        ];

        if (isset($parameters['uniqueKey']) && $parameters['uniqueKey'] !== '') {
            $task['uniqueKey'] = $parameters['uniqueKey'];
        }

        // No connection_request: the NBI returns the task _id immediately and
        // MonitorGenieAcsTask owns polling. GenieACS replaces any existing task
        // with the same device + uniqueKey, so retries stay idempotent.
        return $this->request()->post(
            '/devices/'.rawurlencode($deviceId).'/tasks',
            $task,
        )->throw()->json();
    }

    /**
     * @return array<string, mixed>
     */
    public function getTask(string $taskId): array
    {
        $response = $this->request()->get('/tasks/', [
            'query' => json_encode(['_id' => $taskId], JSON_THROW_ON_ERROR),
        ])->throw()->json();

        $task = $this->firstRecord($response);

        if ($task === []) {
            // GenieACS deletes a task once the CPE executes it successfully, so
            // an absent task usually means it completed. Faulted tasks stay queued,
            // but an absent task can also mean it was deleted without succeeding
            // (e.g. replaced via uniqueKey or removed by an administrator).
            return ['_id' => $taskId, 'status' => 'done'];
        }

        $deviceId = $task['device'] ?? null;

        if (is_string($deviceId) && $deviceId !== '' && $this->hasFault($deviceId, $taskId)) {
            return [...$task, 'status' => 'failed'];
        }

        return [...$task, 'status' => 'pending'];
    }

    /**
     * @return array<string, mixed>
     */
    public function retryTask(string $taskId): array
    {
        // GenieACS responds with an empty body; the task is requeued in place.
        $this->request()->post('/tasks/'.rawurlencode($taskId).'/retry')->throw();

        return ['_id' => $taskId, 'status' => 'queued'];
    }

    private function hasFault(string $deviceId, string $taskId): bool
    {
        $response = $this->request()->get('/faults/', [
            'query' => json_encode(['_id' => $deviceId.':task_'.$taskId], JSON_THROW_ON_ERROR),
        ])->throw()->json();

        return is_array($response) && $response !== [];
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
