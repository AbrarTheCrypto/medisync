<?php

namespace App\Providers;

use App\Http\Middleware\BlockAbusers;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Stop on hidden mistakes (such as slow query loops) while developing, never on the live site.
        Model::shouldBeStrict(! $this->app->isProduction());

        Password::defaults(fn () => Password::min(8)->letters()->numbers());

        // Links always lead to the address in .env. Otherwise a visitor could send a false address along
        // and the mail for a new password would lead to that false site.
        if ($this->app->isProduction()) {
            URL::forceRootUrl(config('app.url'));
            URL::forceScheme(parse_url(config('app.url'), PHP_URL_SCHEME) ?: 'https');
        }

        $this->rateLimits();
    }

    /** How often one visitor may do something. Used in routes as ->middleware('throttle:login') */
    private function rateLimits(): void
    {
        $address = BlockAbusers::address(...);
        $who = BlockAbusers::who(...);                              // "user 12", or the address of a visitor

        // The word "mail" keeps the counters apart: typing 12 as an email must not count against user 12.
        $account = fn (Request $request) => $request->user() ? $who($request) : 'mail '.($request->input('email') ?? $address($request));

        // Everything from one address, also when nothing is found. It stands before the login and the session (bootstrap/app.php).
        // A whole class can sit behind one address.
        RateLimiter::for('address', fn (Request $request) => Limit::perMinute(3000)->by('all:'.$address($request)));

        // Whoever is logged in is also counted alone: pages in a minute, changes in a minute and changes in a day.
        RateLimiter::for('web', fn (Request $request) => match (true) {
            ! $request->user() => $request->isMethod('get') ? Limit::none() : Limit::perMinute(600)->by('write:'.$address($request)),
            $request->isMethod('get') => Limit::perMinute(200)->by('all:'.$who($request)),
            default => [
                Limit::perMinute(60)->by('write:'.$who($request)),
                Limit::perDay(1500)->by('day:'.$who($request)),
                // Without an account it is easy to come as somebody new, so guests of one address are also counted together.
                ...($request->user()->isGuest() ? [Limit::perDay(10000)->by('guests:'.$address($request))] : []),
            ],
        });

        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by('login:'.$account($request).$address($request)),
            Limit::perHour(60)->by('login:'.$account($request)),     // guessing one account from many addresses
            Limit::perHour(100)->by('login:'.$address($request)),   // guessing many accounts from one address
        ]);

        RateLimiter::for('start', fn (Request $request) => [                     // use the app without an account: a whole class can do it at once
            Limit::perHour(120)->by('start:'.$address($request)),
            Limit::perDay(300)->by('start day:'.$address($request)),
        ]);
        RateLimiter::for('key', fn (Request $request) => Limit::perMinutes(5, 5)->by('key:'.($request->session()->get('half')['id'] ?? $who($request))));      // the code from the phone of the admin
        RateLimiter::for('register', fn (Request $request) => Limit::perDay(300)->by('register:'.$address($request)));
        RateLimiter::for('code', fn (Request $request) => Limit::perMinute(10)->by('code:'.$request->session()->getId()));      // SignUp counts the wrong tries
        RateLimiter::for('email', fn (Request $request) => [
            Limit::perHour(3)->by('email:'.$account($request)),
            Limit::perHour(10)->by('email:'.$address($request)),
        ]);
        RateLimiter::for('demo', fn (Request $request) => $request->session()->has('demo_room')
            ? Limit::perMinute(60)->by('demo:'.$request->session()->getId())        // only another role in the same room
            : Limit::perHour(400)->by('demo:'.$address($request)));                 // a new room
        RateLimiter::for('upload', fn (Request $request) => Limit::perHour(10)->by('upload:'.$who($request)));
        RateLimiter::for('scan', fn (Request $request) => [                                            // reading a photo needs a whole processor for some seconds
            Limit::perHour($request->user()->isGuest() ? 5 : 20)->by('scan:'.$who($request)),
            Limit::perMinute(10)->by('scan:'.$address($request)),
        ]);
        RateLimiter::for('invite', fn (Request $request) => Limit::perHour(20)->by('invite:'.$who($request)));
        RateLimiter::for('ask', fn (Request $request) => Limit::perHour(20)->by('ask:'.$who($request)));     // questions to doctors and complaints
        RateLimiter::for('blood', fn (Request $request) => Limit::perHour(20)->by('blood:'.$who($request)));     // new requests and answers of donors
        RateLimiter::for('public', fn (Request $request) => Limit::perMinute(300)->by('public:'.$address($request)));
    }
}
