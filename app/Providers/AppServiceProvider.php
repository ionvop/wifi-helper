<?php

namespace App\Providers;

use App\Services\GenieACS\Contracts\GenieAcsClient;
use App\Services\GenieACS\GenieAcsApiClient;
use App\Services\GenieACS\MockGenieAcsClient;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(GenieAcsClient::class, function (): GenieAcsClient {
            $driver = config('genieacs.driver');

            return match ($driver) {
                'mock' => new MockGenieAcsClient,
                'api' => new GenieAcsApiClient,
                default => throw new \InvalidArgumentException("Unsupported GenieACS driver: {$driver}"),
            };
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('login', function (Request $request): Limit {
            $identity = $request->input('identity');
            $key = is_string($identity) ? mb_strtolower(trim($identity)) : '';

            return Limit::perMinute(5)->by($key.'|'.$request->ip());
        });

        if (app()->isProduction() && config('app.force_https')) {
            URL::forceHttps();
        }

        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
