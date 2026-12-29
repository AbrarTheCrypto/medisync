<?php

namespace App\Http\Middleware;

use App\Support\SecondKey;
use Closure;
use Illuminate\Http\Request;

/** On the live site an admin first connects an app on his phone. From then on a password alone opens nothing (Support/SecondKey). */
class SecondStep
{
    public function handle(Request $request, Closure $next)
    {
        $admin = $request->user();

        return config('app.second_key') && ! $admin->demo_room && ! SecondKey::has($admin) ? redirect()->route('key.new') : $next($request);
    }
}
