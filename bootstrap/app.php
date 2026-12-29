<?php

use App\Http\Middleware\BlockAbusers;
use App\Http\Middleware\CleanInput;
use App\Http\Middleware\KeepTyped;
use App\Http\Middleware\Known;
use App\Http\Middleware\LastSeen;
use App\Http\Middleware\Role;
use App\Http\Middleware\SecondStep;
use App\Http\Middleware\SecureHeaders;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\Visitor;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Exceptions\MathException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend([SecureHeaders::class, SetLocale::class]);         // around everything else, so that every error page gets the headers and the language too
        // For every request, also when nothing is found. The limit for one address stands before the login and the session.
        $middleware->append([CleanInput::class, ThrottleRequests::class.':address']);
        $middleware->web(append: [BlockAbusers::class, 'throttle:web', LastSeen::class, KeepTyped::class]);
        $middleware->prependToPriorityList(AuthenticatesRequests::class, LastSeen::class);      // before "auth", which then stops a blocked account like any visitor
        $middleware->trimStrings(except: ['password', 'current_password', 'confirm_password']);      // a space can be a part of a password
        $middleware->authenticateSessions();                // a new password logs out every other device
        $middleware->alias(['role' => Role::class, 'visitor' => Visitor::class, 'known' => Known::class, 'second' => SecondStep::class]);
        $middleware->redirectGuestsTo(function (Request $request) {
            KeepTyped::keep($request);                      // the log in has ended while somebody was typing

            return route('login');
        });
        $middleware->encryptCookies(except: ['size', 'language']);     // no secrets: only the letters and the language
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash('confirm_password');         // a typed password is never kept for the next page

        // Nobody types a number like 1e999999999. Laravel can not compare it, and that is a mistake of the sender, not an error of the site.
        $exceptions->map(MathException::class, fn (MathException $e) => new HttpException(422, previous: $e));

        // An old browser shows only the secret token, and the page was open for longer than a login lasts: the form comes back with everything in it.
        $exceptions->render(function (HttpException $e, Request $request) {
            if ($e->getPrevious() instanceof TokenMismatchException && ! $request->expectsJson()) {
                return back()->withInput($request->except(KeepTyped::SECRET))
                    ->withErrors(['limit' => __('The page was open for too long. Nothing is lost. Press the button once more.')]);
            }
        });

        // Too many tries on a form: go back and say when to try again.
        // Only looking at pages is never a reason to lock a network out, a whole class can sit behind one address.
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->isMethod('get')) {
                return null;
            }

            BlockAbusers::strike($request);

            if (! $request->expectsJson() && $request->hasSession()) {
                $minutes = max(1, (int) ceil(($e->getHeaders()['Retry-After'] ?? 60) / 60));

                return back()->withInput($request->except('password', 'current_password', 'confirm_password'))
                    ->withErrors(['limit' => __('Too many tries. Wait :minutes minutes and try again.', ['minutes' => num($minutes)])]);
            }
        });
    })->create();
