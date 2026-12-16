<?php

namespace Database\Seeders;

use App\Enums\AccountStatus;
use App\Models\Router;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Demo data seeding is disabled in production.');

            return;
        }

        $user = User::factory()->active()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'isp_customer_id' => 'ISP-00001',
            'username' => 'demo-customer',
            'status' => AccountStatus::Active,
        ]);

        $this->callWith(RouterSeeder::class, ['user' => $user]);

        $router = Router::query()->whereBelongsTo($user)->sole();

        $this->call(RouterParameterMappingSeeder::class);
        $this->callWith(WifiChangeRequestSeeder::class, ['user' => $user, 'router' => $router]);

        $this->command?->info('Demo data seeded using the default mock GenieACS driver.');
    }
}
