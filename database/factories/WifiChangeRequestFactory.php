<?php

namespace Database\Factories;

use App\Enums\WifiRequestStatus;
use App\Models\Router;
use App\Models\User;
use App\Models\WifiChangeRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WifiChangeRequest>
 */
class WifiChangeRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'router_id' => Router::factory(),
            'user_id' => User::factory(),
            'genieacs_task_id' => null,
            'requested_ssid' => 'Demo-WiFi-'.fake()->numerify('##'),
            'status' => WifiRequestStatus::Pending,
            'error_message' => null,
            'wifi_password_encrypted' => null,
            'wifi_password_expires_at' => null,
            'attempts' => 0,
            'idempotency_key' => null,
            'submitted_at' => null,
            'completed_at' => null,
        ];
    }

    /**
     * Indicate that the request completed successfully.
     */
    public function successful(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => WifiRequestStatus::Successful,
            'attempts' => 1,
            'submitted_at' => now()->subMinutes(10),
            'completed_at' => now()->subMinutes(9),
        ]);
    }

    /**
     * Indicate that the request failed.
     */
    public function failed(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => WifiRequestStatus::Failed,
            'error_message' => 'The Wi-Fi change could not be applied. Please try again.',
            'attempts' => 4,
            'submitted_at' => now()->subMinutes(20),
            'completed_at' => now()->subMinutes(19),
        ]);
    }

    /**
     * Indicate that the request is pending.
     */
    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => WifiRequestStatus::Pending,
            'attempts' => 0,
            'submitted_at' => null,
            'completed_at' => null,
        ]);
    }

    /**
     * Indicate that the request is being processed.
     */
    public function processing(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => WifiRequestStatus::Processing,
            'attempts' => 1,
            'submitted_at' => now()->subSeconds(10),
            'completed_at' => null,
        ]);
    }

    /**
     * Indicate that the request timed out.
     */
    public function timedOut(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => WifiRequestStatus::TimedOut,
            'error_message' => 'The Wi-Fi change took too long. Please try again.',
            'attempts' => 4,
            'submitted_at' => now()->subMinutes(2),
            'completed_at' => now()->subMinutes(1),
        ]);
    }
}
