<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Support\Push;
use App\Support\Reminders;
use Illuminate\Http\Request;

/** Reminders on the phone, also when the app is closed. See Support/Reminders (what is due) and Support/Push (wake the phone). */
class ReminderController extends Controller
{
    /** "Remind me": keep the address that the browser gave us. */
    public function store(Request $request)
    {
        $address = $request->validate(['address' => ['required', 'string', 'max:1000']])['address'];
        abort_unless(Push::isPushService($address), 422);

        // The same phone may have belonged to another account before. Now it belongs to this one.
        Device::where('address_hash', hash('sha256', $address))->delete();
        $request->user()->devices()->create(['address' => $address, 'address_hash' => hash('sha256', $address)]);

        // Five phones are enough for one person, the oldest ones go. So nobody can make this server send thousands of messages.
        $newest = $request->user()->devices()->latest('id')->limit(5)->pluck('id');
        $request->user()->devices()->whereNotIn('id', $newest)->delete();

        return response()->json(['ok' => true], 201);
    }

    /** "No more reminders", for all phones of this account. */
    public function destroy(Request $request)
    {
        $request->user()->devices()->delete();

        return back()->with('done', __('Reminders are off'));
    }

    /** The phone woke up and asks what is due (public/sw.js). */
    public function due(Request $request)
    {
        return response()->json(Reminders::between($request->user(), now()->subMinutes(10), now()));
    }
}
