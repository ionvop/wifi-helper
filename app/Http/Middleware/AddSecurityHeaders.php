<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AddSecurityHeaders
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        if (app()->isProduction()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        if ($request->user() !== null && ! $this->isStaticPwaAsset($request)) {
            $response->headers->set('Cache-Control', 'no-store');
        }

        return $response;
    }

    /**
     * Determine whether the request is for a public static PWA asset.
     */
    private function isStaticPwaAsset(Request $request): bool
    {
        return $request->is('build/assets/*')
            || $request->is('icons/*')
            || $request->is('favicon.*')
            || $request->is('apple-touch-icon.png')
            || $request->is('manifest.json')
            || $request->is('service-worker.js')
            || $request->is('offline.html');
    }
}
