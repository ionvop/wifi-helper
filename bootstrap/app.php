<?php

use App\Exceptions\GenieAcsException;
use App\Http\Middleware\AddSecurityHeaders;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('wifi:sweep-stale-requests')
            ->everyMinute()
            ->withoutOverlapping(5)
            ->onOneServer();

        $schedule->command('db:backup')
            ->daily()
            ->withoutOverlapping()
            ->onOneServer();
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn (Request $request) => route('login'));
        $middleware->append(AddSecurityHeaders::class);

        $trustedProxies = $_ENV['TRUSTED_PROXIES'] ?? $_SERVER['TRUSTED_PROXIES'] ?? null;

        if (is_string($trustedProxies) && trim($trustedProxies) !== '') {
            $middleware->trustProxies(
                at: array_values(array_filter(array_map('trim', explode(',', $trustedProxies)))),
                headers: Request::HEADER_X_FORWARDED_FOR
                    | Request::HEADER_X_FORWARDED_HOST
                    | Request::HEADER_X_FORWARDED_PORT
                    | Request::HEADER_X_FORWARDED_PROTO,
            );
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->context(fn (): array => [
            'request_id' => request()->headers->get('X-Request-ID') ?: (string) Str::uuid(),
        ]);

        $exceptions->render(function (GenieAcsException $exception, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => __('The router management service is temporarily unavailable.'),
                ], 500);
            }

            return response()->view('errors.500', status: 500);
        });
    })->create();
