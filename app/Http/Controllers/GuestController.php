<?php

namespace App\Http\Controllers;

use App\Support\Guest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** "Use it now": the app opens with one tap, an account can come later. */
class GuestController extends Controller
{
    public function start(Request $request)
    {
        if (! $request->user()) {
            Auth::login(Guest::start());
            $request->session()->regenerate();
        }

        return redirect()->route('app');
    }
}
