<?php

use App\Enums\AccountStatus;

test('cases expose the expected backed values', function (AccountStatus $status, string $value) {
    expect($status->value)->toBe($value);
})->with([
    'active' => [AccountStatus::Active, 'active'],
    'suspended' => [AccountStatus::Suspended, 'suspended'],
    'inactive' => [AccountStatus::Inactive, 'inactive'],
]);

test('only active accounts are eligible for Wi-Fi changes', function (AccountStatus $status, bool $eligible) {
    expect($status->isEligibleForWifiChanges())->toBe($eligible);
})->with([
    'active' => [AccountStatus::Active, true],
    'suspended' => [AccountStatus::Suspended, false],
    'inactive' => [AccountStatus::Inactive, false],
]);
