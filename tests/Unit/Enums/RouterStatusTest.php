<?php

use App\Enums\RouterStatus;

test('cases expose the expected backed values', function (RouterStatus $status, string $value) {
    expect($status->value)->toBe($value);
})->with([
    'online' => [RouterStatus::Online, 'online'],
    'offline' => [RouterStatus::Offline, 'offline'],
    'unknown' => [RouterStatus::Unknown, 'unknown'],
]);
