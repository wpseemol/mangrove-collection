<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $response->headers->add([
            'X-Content-Type-Options' => 'nosniff',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(self)',
        ]);

        if ($request->is('api/*', 'sanctum/*')) {
            $response->headers->add([
                'X-Frame-Options' => 'DENY',
                'Referrer-Policy' => 'no-referrer',
                'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'none'",
            ]);
        } else {
            // Script sources stay open: admins add analytics and pixel scripts from the dashboard.
            $response->headers->add([
                'X-Frame-Options' => 'SAMEORIGIN',
                'Referrer-Policy' => 'strict-origin-when-cross-origin',
                'Content-Security-Policy' => "frame-ancestors 'self'; base-uri 'self'; object-src 'none'",
            ]);
        }

        if ($request->is('dashboard', 'dashboard/*')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        // Personal data must never land in a shared or browser cache.
        if ($request->is(
            'api/v1/auth/*', 'api/v1/account/*', 'api/v1/admin/*', 'api/v1/checkout', 'sanctum/*',
            'account', 'account/*', 'cart', 'checkout', 'order-success', 'login', 'register',
            'forgot-password', 'reset-password', 'dashboard', 'dashboard/*', 'livewire*',
        )) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        $response->headers->remove('X-Powered-By');

        return $response;
    }
}
