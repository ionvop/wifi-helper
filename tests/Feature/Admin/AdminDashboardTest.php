<?php

use App\Enums\RouterStatus;
use App\Enums\WifiRequestStatus;
use App\Models\Router;
use App\Models\User;
use App\Models\WifiChangeRequest;
use Illuminate\Support\Facades\DB;

test('the dashboard shows operational summary counts', function () {
    $admin = User::factory()->admin()->create();

    $activeOne = User::factory()->active()->create(['name' => 'Active One']);
    $activeTwo = User::factory()->active()->create(['name' => 'Active Two']);
    $suspended = User::factory()->suspended()->create(['name' => 'Suspended One']);
    User::factory()->admin()->create(['name' => 'Another Admin']);

    $routerOne = Router::factory()->for($activeOne)->online()->create(['model' => 'Model-A']);
    $routerTwo = Router::factory()->for($activeTwo)->online()->create(['model' => 'Model-B']);
    $routerThree = Router::factory()->for($suspended)->offline()->create(['model' => 'Model-C']);
    $routerFour = Router::factory()->for($activeOne)->create([
        'status' => RouterStatus::Unknown,
        'model' => 'Model-D',
    ]);

    WifiChangeRequest::factory()->recycle($activeOne, $routerOne)->pending()->create([
        'requested_ssid' => 'SSID-Pending',
    ]);
    WifiChangeRequest::factory()->recycle($activeTwo, $routerTwo)->processing()->create([
        'requested_ssid' => 'SSID-Processing',
    ]);
    WifiChangeRequest::factory()->recycle($suspended, $routerThree)->successful()->create([
        'requested_ssid' => 'SSID-Success',
    ]);
    WifiChangeRequest::factory()->recycle($activeOne, $routerFour)->failed()->create([
        'requested_ssid' => 'SSID-Failed',
        'genieacs_task_id' => 'task-failed',
    ]);
    WifiChangeRequest::factory()->recycle($activeTwo, $routerTwo)->timedOut()->create([
        'requested_ssid' => 'SSID-TimedOut',
        'genieacs_task_id' => 'task-timed-out',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));

    $response->assertOk()
        ->assertSee('SSID-Failed')
        ->assertSee('SSID-TimedOut')
        ->assertSee('Active One')
        ->assertSee('Model-D')
        ->assertViewHas('customerTotal', 3)
        ->assertViewHas('routerTotal', 4)
        ->assertViewHas('requestTotal', 5)
        ->assertViewHas('customerCounts', fn (array $counts): bool => ($counts['active'] ?? 0) === 2
            && ($counts['suspended'] ?? 0) === 1
            && ($counts['inactive'] ?? 0) === 0)
        ->assertViewHas('routerCounts', fn (array $counts): bool => ($counts['online'] ?? 0) === 2
            && ($counts['offline'] ?? 0) === 1
            && ($counts['unknown'] ?? 0) === 1)
        ->assertViewHas('requestCounts', fn (array $counts): bool => ($counts[WifiRequestStatus::Pending->value] ?? 0) === 1
            && ($counts[WifiRequestStatus::Processing->value] ?? 0) === 1
            && ($counts[WifiRequestStatus::Successful->value] ?? 0) === 1
            && ($counts[WifiRequestStatus::Failed->value] ?? 0) === 1
            && ($counts[WifiRequestStatus::TimedOut->value] ?? 0) === 1);
});

test('the dashboard query count stays bounded', function () {
    $admin = User::factory()->admin()->create();

    $customers = User::factory()->count(5)->active()->create();
    $router = Router::factory()->for($customers->first())->create();

    foreach ($customers as $customer) {
        WifiChangeRequest::factory()->recycle($customer, $router)->failed()->create([
            'genieacs_task_id' => 'task-'.$customer->id,
        ]);
    }

    DB::flushQueryLog();
    DB::enableQueryLog();

    try {
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();

        $queryCount = count(DB::getQueryLog());
    } finally {
        DB::disableQueryLog();
    }

    expect($queryCount)->toBeLessThanOrEqual(10);
});
