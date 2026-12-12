<?php

use App\Exceptions\GenieAcsException;
use App\Services\GenieACS\Contracts\GenieAcsClient;
use App\Services\GenieACS\GenieAcsService;
use GuzzleHttp\Psr7\Response as Psr7Response;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Mockery as m;
use Mockery\MockInterface;

function serviceClient(): MockInterface
{
    return m::mock(GenieAcsClient::class);
}

test('normalizes sparse device and wifi payloads', function () {
    $client = serviceClient();
    $client->shouldReceive('getDevice')->once()->with('device-1')->andReturn(['_deviceId_' => 'device-1']);
    $client->shouldReceive('getWifiSettings')->once()->with('device-1')->andReturn(['SSID' => 'Home-WiFi']);

    $service = new GenieAcsService($client);

    expect($service->getDevice('device-1'))->toBe([
        'deviceId' => 'device-1',
        'serialNumber' => null,
        'online' => null,
    ])->and($service->getWifiSettings('device-1'))->toBe([
        'ssid' => 'Home-WiFi',
        'ssidParameter' => null,
        'passwordParameter' => null,
        'password' => null,
    ]);
});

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
