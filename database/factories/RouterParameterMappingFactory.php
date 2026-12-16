<?php

namespace Database\Factories;

use App\Models\Router;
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
            'ssid_min_length' => 1,
            'ssid_max_length' => 32,
            'ssid_pattern' => null,
            'password_min_length' => 8,
            'password_max_length' => 63,
            'password_pattern' => null,
            'enabled' => true,
        ];
    }

    /**
     * Match the manufacturer, model, and firmware of a router.
     */
    public function forDevice(Router $router): static
    {
        return $this->state(fn (array $attributes) => [
            'manufacturer' => $router->manufacturer,
            'model' => $router->model,
            'firmware_version' => $router->firmware_version,
        ]);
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
