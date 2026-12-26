<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\IpUtils;

/** Who keeps hitting the rate limits is locked out for half an hour: an account, or the address of a visitor without one. */
class BlockAbusers
{
    private const STRIKES = 100;

    private const MINUTES = 30;

    /** Always open. A whole network can be behind one locked address, and somebody in it may need first aid right now. */
    private const OPEN = ['first-aid', 'first-aid.show', 'card', 'offline', 'logout'];

    public function handle(Request $request, Closure $next)
    {
        abort_if(! $request->routeIs(self::OPEN) && Cache::has('blocked:'.self::who($request)), 429);

        return $next($request);
    }

    /** Called every time a rate limit stops a request (see bootstrap/app.php). */
    public static function strike(Request $request): void
    {
        if (RateLimiter::hit('strikes:'.self::who($request), 600) > self::STRIKES) {
            Cache::put('blocked:'.self::who($request), true, now()->addMinutes(self::MINUTES));
        }
    }

    /** The name under which somebody is counted: the account, or the address of a visitor without one. */
    public static function who(Request $request): string
    {
        return $request->user() ? 'user '.$request->user()->id : self::address($request);
    }

    /** One home with IPv6 has millions of addresses and only the first half stays the same. So only that half counts. */
    public static function address(Request $request): string
    {
        return IpUtils::anonymize($request->ip(), 0);
    }
}
