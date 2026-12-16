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
        // Demo-only placeholder for the mock driver. Real hardware needs a
        // mapping whose parameter paths are read from the device's live tree.
        RouterParameterMapping::factory()->create([
            'manufacturer' => 'DemoRouter',
            'model' => 'DR-1000',
            'firmware_version' => '1.0.0',
        ]);
    }
}
