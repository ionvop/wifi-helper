<?php

namespace Database\Seeders;

use App\Models\Router;
use App\Models\User;
use App\Models\WifiChangeRequest;
use Illuminate\Database\Seeder;

class WifiChangeRequestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(User $user, Router $router): void
    {
        WifiChangeRequest::factory()->recycle($user, $router)->successful()->create([
            'requested_ssid' => 'Demo-WiFi-Updated',
            'genieacs_task_id' => 'mock-task-0001',
            'idempotency_key' => 'demo-request-0001',
        ]);

        WifiChangeRequest::factory()->recycle($user, $router)->failed()->create([
            'requested_ssid' => 'Demo-WiFi-Failed',
            'genieacs_task_id' => 'mock-task-0002',
            'idempotency_key' => 'demo-request-0002',
        ]);

        WifiChangeRequest::factory()->recycle($user, $router)->successful()->create([
            'requested_ssid' => 'Demo-WiFi-Older',
            'genieacs_task_id' => 'mock-task-0003',
            'idempotency_key' => 'demo-request-0003',
            'created_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ]);
    }
}
