<?php

namespace Database\Factories;

use App\Models\RouterParameterMapping;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RouterParameterMapping>
 */
class RouterParameterMappingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'manufacturer' => 'DemoRouter',
            'model' => 'DR-1000',
            'firmware_version' => '1.0.0',
            'data_model' => 'TR-181',
            'ssid_parameter' => 'Device.WiFi.SSID.1.SSID',
            'password_parameter' => 'Device.WiFi.AccessPoint.1.Security.KeyPassphrase',
            'enabled' => true,
        ];
    }

    /**
     * Indicate that the mapping is disabled.
     */
    public function disabled(): static
    {
        return $this->state(fn (array $attributes) => [
            'enabled' => false,
        ]);
    }
}
