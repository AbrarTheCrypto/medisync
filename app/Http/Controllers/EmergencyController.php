<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\Person;
use App\Support\FirstAid;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** 999, the people to call, and a card that works without logging in. */
class EmergencyController extends Controller
{
    public function index(Person $person)
    {
        return view('emergency', ['person' => $person->load('contacts'), 'topics' => FirstAid::first()]);
    }

    public function store(Request $request, Person $person)
    {
        $contact = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'relation' => ['nullable', 'string', 'max:30'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^\+?[0-9][0-9 \-]{2,18}$/'],
        ]);

        return $person->oneAtATime(function () use ($person, $contact) {
            $same = $person->contacts()->firstWhere('phone', $contact['phone']);       // the same number again: only the name may be a new one

            if (! $same && $person->contacts()->count() >= 6) {
                return back()->withErrors(['name' => __('Six numbers are enough. Remove one first.')]);
            }

            $same ? $same->update($contact) : $person->contacts()->create($contact);

            return back()->with('done', __('Number saved'));
        });
    }

    public function destroy(Person $person, Contact $contact)
    {
        $contact->delete();

        return back()->with('done', __('Number removed'));
    }

    /** Turn the public card on (with a new secret code) or off. */
    public function toggle(Request $request, Person $person)
    {
        $on = $request->validate(['on' => ['required', 'boolean']])['on'];

        $person->forceFill(['card_code' => $on ? Str::random(24) : null])->save();
        $person->log($on ? 'card.on' : 'card.off');

        return back()->with('done', $on ? __('The card is on. Old codes stopped working.') : __('The card is off'));
    }

    /** What a stranger sees after scanning the code: only what helps in an emergency. */
    public function card(string $code)
    {
        $person = Person::with('contacts', 'medicines')->where('card_code', $code)->firstOrFail();

        return view('card', ['person' => $person, 'medicines' => $person->currentMedicines()]);
    }
}
