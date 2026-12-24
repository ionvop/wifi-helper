<?php

use App\Enums\WifiRequestStatus;
use App\Models\WifiChangeRequest;
use App\Services\WifiPasswordReplayService;

function replayRequest(): WifiChangeRequest
{
    return WifiChangeRequest::factory()->create([
        'status' => WifiRequestStatus::Pending,
        'submitted_at' => now(),
    ]);
}

test('store consume restore consume returns the original plaintext password', function () {
    $request = replayRequest();
    $service = app(WifiPasswordReplayService::class);
    $password = 'NeverEchoThisPassword123!';

    $service->store($request, $password);

    expect($service->consume($request))->toBe($password);

    $service->restore($request, $password);

    expect($request->refresh()->wifi_password_encrypted)->toBe($password)
        ->and($service->consume($request))->toBe($password);
});

test('restored password is stored encrypted at rest', function () {
    $request = replayRequest();
    $service = app(WifiPasswordReplayService::class);
    $password = 'NeverEchoThisPassword123!';

    $service->store($request, $password);
    $service->consume($request);
    $service->restore($request, $password);

    $raw = WifiChangeRequest::query()->whereKey($request->id)->toBase()->value('wifi_password_encrypted');

    expect($raw)->toBeString()
        ->and($raw)->not->toBe($password)
        ->and($raw)->not->toContain($password);
});
