<?php

namespace App\Http\Controllers;

use App\Support\DemoWorld;
use App\Support\SampleFamily;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Two kinds of example: a practice room for visitors, and the example family in a new account. */
class DemoController extends Controller
{
    /** One tap opens the app as a caregiver, a parent, a doctor or an admin, in a private practice room. */
    public function start(Request $request, string $role)
    {
        abort_unless(config('app.demo'), 404);
        $room = $request->session()->get('demo_room');
        $user = $room ? DemoWorld::account($room, $role) : null;

        if (! $user) {
            $room = DemoWorld::build();
            $user = DemoWorld::account($room, $role);
        }

        $user->forceFill(['blocked_at' => null])->save();    // the visitor may have blocked this account as the admin of the room
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('demo_room', $room);

        return redirect($user->homeUrl());
    }

    /** "Start the example again": as fresh as in a new account, for example before a presentation. */
    public function newSample(Request $request)
    {
        SampleFamily::for($request->user());

        return redirect()->route('app')->with('done', __('The example family is new again.'));
    }

    /** "Remove the example": the invented family goes, the own profiles stay. */
    public function removeSample(Request $request)
    {
        SampleFamily::remove($request->user());

        return redirect()->route('app')->with('done', __('The example is gone. Now it is your family.'));
    }
}
