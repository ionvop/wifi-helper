<?php

namespace Database\Factories;

use App\Enums\RouterStatus;
use App\Models\Router;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Router>
 */
class RouterFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'genieacs_device_id' => 'mock-device-'.fake()->unique()->numerify('####'),
            'serial_number' => fake()->unique()->bothify('SN-####-????'),
            'mac_address' => fake()->unique()->macAddress(),
            'manufacturer' => 'DemoRouter',
            'model' => 'DR-1000',
            'firmware_version' => '1.0.0',
            'status' => RouterStatus::Unknown,
        ];
    }

    /**
     * Indicate that the router is online.
     */
    public function online(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => RouterStatus::Online,
        ]);
    }

    /**
     * Indicate that the router is offline.
     */
    public function offline(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => RouterStatus::Offline,
        ]);
    }
}
