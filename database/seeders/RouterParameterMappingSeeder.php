<?php

namespace Database\Seeders;

use App\Models\RouterParameterMapping;
use Illuminate\Database\Seeder;

class RouterParameterMappingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        RouterParameterMapping::factory()->create([
            'manufacturer' => 'DemoRouter',
            'model' => 'DR-1000',
            'firmware_version' => '1.0.0',
        ]);
    }
}
