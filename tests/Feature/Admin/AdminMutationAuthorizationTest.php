<?php

use App\Models\Router;
use App\Models\RouterParameterMapping;
use App\Models\User;
use App\Models\WifiChangeRequest;

test('customers cannot perform any administrator mutation', function () {
    $customer = User::factory()->active()->create();
    $router = Router::factory()->for($customer)->create();
    $mapping = RouterParameterMapping::factory()->create();
    $wifiRequest = WifiChangeRequest::factory()->recycle($customer, $router)->failed()->create([
        'genieacs_task_id' => 'task-auth-1',
    ]);

    $mutations = [
        ['post', route('admin.customers.store')],
        ['patch', route('admin.customers.update', $customer)],
        ['patch', route('admin.customers.status', $customer)],
        ['patch', route('admin.customers.password', $customer)],
        ['post', route('admin.routers.store')],
        ['patch', route('admin.routers.update', $router)],
        ['post', route('admin.mappings.store')],
        ['patch', route('admin.mappings.update', $mapping)],
        ['patch', route('admin.mappings.toggle', $mapping)],
        ['post', route('admin.requests.retry', $wifiRequest)],
    ];

    $this->actingAs($customer);

    foreach ($mutations as [$method, $url]) {
        $this->{$method}($url)->assertForbidden();
    }
});
