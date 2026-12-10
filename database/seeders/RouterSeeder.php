<?php

namespace Database\Seeders;

use App\Enums\RouterStatus;
use App\Models\Router;
use App\Models\User;
use Illuminate\Database\Seeder;

class RouterSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(User $user): void
    {
        Router::factory()->recycle($user)->create([
            'genieacs_device_id' => 'mock-device-0001',
            'serial_number' => 'DEMO-SERIAL-0001',
            'mac_address' => '00:11:22:33:44:55',
            'status' => RouterStatus::Online,
        ]);

        Router::factory()->recycle($user)->create([
            'genieacs_device_id' => 'mock-device-0002',
            'serial_number' => 'DEMO-SERIAL-0002',
            'mac_address' => '00:11:22:33:44:66',
            'status' => RouterStatus::Offline,
        ]);
    }
}
