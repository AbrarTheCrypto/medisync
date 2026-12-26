<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Tells the browser what this site may load. No code from other sites, no frames, no inline scripts. */
class SecureHeaders
{
    private const POLICY = "default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data: blob:; "
        ."font-src 'self'; connect-src 'self'; manifest-src 'self'; worker-src 'self'; object-src 'none'; "
        ."base-uri 'none'; form-action 'self'; frame-ancestors 'none'";

    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        // Laravel's own error page (only while developing) needs inline styles.
        if (config('app.debug') && $response->getStatusCode() >= 500) {
            return $response;
        }

        $response->headers->add([
            'Content-Security-Policy' => self::POLICY,
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'same-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), payment=(), geolocation=(self)',
        ]);

        if ($request->secure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // No page stays in the browser: not after logging out, and not on the phone of a stranger. Only a file that somebody saves.
        if (! $response->headers->has('Content-Disposition')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
