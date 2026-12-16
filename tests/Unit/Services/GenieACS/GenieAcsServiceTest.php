<?php

use App\Exceptions\GenieAcsException;
use App\Services\GenieACS\Contracts\GenieAcsClient;
use App\Services\GenieACS\GenieAcsService;
use GuzzleHttp\Psr7\Response as Psr7Response;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Mockery as m;
use Mockery\MockInterface;

uses(TestCase::class);

function serviceClient(): MockInterface
{
    return m::mock(GenieAcsClient::class);
}

test('normalizes sparse device and wifi payloads', function () {
    $client = serviceClient();
    $client->shouldReceive('getDevice')->once()->with('device-1')->andReturn(['_deviceId_' => 'device-1']);
    $client->shouldReceive('getWifiSettings')->once()->with('device-1', null)->andReturn(['SSID' => 'Home-WiFi']);

    $service = new GenieAcsService($client);

    expect($service->getDevice('device-1'))->toBe([
        'deviceId' => 'device-1',
        'serialNumber' => null,
        'online' => null,
    ])->and($service->getWifiSettings('device-1'))->toBe([
        'ssid' => 'Home-WiFi',
    ]);
});

test('normalizes nested nbi device payloads and serial numbers', function () {
    $client = serviceClient();
    $client->shouldReceive('getDevice')->once()->with('device-1')->andReturn([
        '_id' => 'device-1',
        '_deviceId' => ['_SerialNumber' => 'SERIAL-123'],
        '_lastInform' => now()->subSeconds(30)->toIso8601String(),
    ]);

    $service = new GenieAcsService($client);

    expect($service->getDevice('device-1'))->toBe([
        'deviceId' => 'device-1',
        'serialNumber' => 'SERIAL-123',
        'online' => true,
    ]);
});

test('derives online status from last inform thresholds', function (?string $lastInform, ?bool $expected) {
    $client = serviceClient();
    $client->shouldReceive('getDevice')->once()->andReturn(array_filter([
        '_id' => 'device-1',
        '_lastInform' => $lastInform,
    ], fn ($value): bool => $value !== null));

    $service = new GenieAcsService($client);

    expect($service->getDevice('device-1')['online'])->toBe($expected);
})->with([
    'recent' => [now()->subSeconds(30)->toIso8601String(), true],
    'stale' => [now()->subSeconds(600)->toIso8601String(), false],
    'missing' => [null, null],
]);

test('normalizes the device list', function () {
    $client = serviceClient();
    $client->shouldReceive('getDevices')->once()->andReturn([
        [
            '_id' => 'device-1',
            '_deviceId' => ['_SerialNumber' => 'SERIAL-1'],
            '_lastInform' => now()->toIso8601String(),
        ],
        [
            '_id' => 'device-2',
            'serialNumber' => 'SERIAL-2',
            'online' => false,
        ],
    ]);

    $service = new GenieAcsService($client);

    expect($service->getDevices())->toBe([
        ['deviceId' => 'device-1', 'serialNumber' => 'SERIAL-1', 'online' => true],
        ['deviceId' => 'device-2', 'serialNumber' => 'SERIAL-2', 'online' => false],
    ]);
});

test('extracts nested wifi parameters for tr-181 and tr-098 paths', function (string $path, array $payload) {
    $client = serviceClient();
    $client->shouldReceive('getWifiSettings')->once()->with('device-1', $path)->andReturn($payload);

    $service = new GenieAcsService($client);

    expect($service->getWifiSettings('device-1', $path))->toBe(['ssid' => 'Home-WiFi']);
})->with([
    'tr-181' => [
        'Device.WiFi.SSID.1.SSID',
        [
            'Device' => [
                'WiFi' => [
                    'SSID' => [
                        '1' => [
                            'SSID' => ['_value' => 'Home-WiFi'],
                        ],
                    ],
                ],
            ],
        ],
    ],
    'tr-098' => [
        'InternetGatewayDevice.LANDevice.1.WLANConfiguration.1.SSID',
        [
            'InternetGatewayDevice' => [
                'LANDevice' => [
                    '1' => [
                        'WLANConfiguration' => [
                            '1' => [
                                'SSID' => ['_value' => 'Home-WiFi'],
                            ],
                        ],
                    ],
                ],
            ],
        ],
    ],
]);

test('normalizes task statuses and identifiers', function (string $rawStatus, string $expected) {
    $client = serviceClient();
    $client->shouldReceive('getTask')->once()->with('task-1')->andReturn([
        'id' => 'task-1',
        'state' => $rawStatus,
    ]);

    $service = new GenieAcsService($client);

    expect($service->getTask('task-1'))->toBe([
        'taskId' => 'task-1',
        'status' => $expected,
    ]);
})->with([
    'queued' => ['Queued', 'queued'],
    'pending' => ['pending', 'pending'],
    'done' => ['DONE', 'done'],
    'failed' => ['failed', 'failed'],
    'timed out' => ['Timed Out', 'timed_out'],
    'timed_out' => ['timed_out', 'timed_out'],
    'timed-out' => ['timed-out', 'timed_out'],
    'timedout' => ['timedout', 'timed_out'],
    'timeout' => ['timeout', 'timed_out'],
    'unknown' => ['mystery', 'pending'],
]);

test('translates request exceptions into safe genieacs exceptions', function () {
    $exception = new RequestException(new Response(new Psr7Response(404), '{"error":"secret-password"}'), 'Client error');
    $client = serviceClient();
    $client->shouldReceive('getDevice')->once()->andThrow($exception);

    try {
        (new GenieAcsService($client))->getDevice('device-1');
        $this->fail('Expected a GenieAcsException.');
    } catch (GenieAcsException $genieAcsException) {
        expect($genieAcsException->getMessage())->toBe('The router management service is temporarily unavailable.')
            ->and($genieAcsException->context())->toMatchArray([
                'operation' => 'getDevice',
                'device_id' => 'device-1',
                'status' => 404,
            ])
            ->and($genieAcsException->context())->not->toContain('secret-password')
            ->and($genieAcsException->context())->not->toContain('https://acs.example.com');
    }
});

test('translates connection exceptions into safe genieacs exceptions', function () {
    $exception = new ConnectionException('Connection failed at https://acs.example.com');
    $client = serviceClient();
    $client->shouldReceive('getDevice')->once()->andThrow($exception);

    try {
        (new GenieAcsService($client))->getDevice('device-1');
        $this->fail('Expected a GenieAcsException.');
    } catch (GenieAcsException $genieAcsException) {
        expect($genieAcsException->context())->toMatchArray([
            'operation' => 'getDevice',
            'device_id' => 'device-1',
            'connection_failure' => true,
        ])->and($genieAcsException->context())->not->toContain('https://acs.example.com');
    }
});

test('translates unexpected exceptions into safe genieacs exceptions', function () {
    $exception = new RuntimeException('Unexpected failure with secret-password');
    $client = serviceClient();
    $client->shouldReceive('getDevice')->once()->andThrow($exception);

    try {
        (new GenieAcsService($client))->getDevice('device-1');
        $this->fail('Expected a GenieAcsException.');
    } catch (GenieAcsException $genieAcsException) {
        expect($genieAcsException->context())->toMatchArray([
            'operation' => 'getDevice',
            'device_id' => 'device-1',
        ])->and($genieAcsException->context())->not->toContain('secret-password');
    }
});
