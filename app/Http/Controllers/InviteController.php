<?php

namespace App\Http\Controllers;

use App\Models\Invite;
use App\Models\Person;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * One-time links. A "helper" link lets somebody see or manage a profile.
 * An "owner" link hands the profile over to the person it is about.
 */
class InviteController extends Controller
{
    public const HOURS = 24;

    /** Make a link. Only its fingerprint is stored, so the link is shown once. */
    public function store(Request $request, Person $person)
    {
        $data = $request->validate([
            'kind' => ['required', 'in:helper,owner'],
            'level' => ['required_if:kind,helper', 'nullable', 'in:view,manage'],
        ]);
        abort_if($person->is_sample || ($data['kind'] === 'owner' && $person->owner_id !== null), 403);

        $token = Str::random(40);
        $person->invites()->create([
            'created_by' => $request->user()->id,
            'kind' => $data['kind'],
            'level' => $data['level'] ?? 'view',
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addHours(self::HOURS),
        ]);
        $person->log($data['kind'] === 'owner' ? 'link.owner' : 'link.'.$data['level']);

        return redirect()->route('family', $person)->with('link', route('invite', $token))->with('kind', $data['kind']);
    }

    public function destroy(Person $person, Invite $invite)
    {
        $invite->delete();

        return back()->with('done', __('The link does not work any more'));
    }

    /** What the link is about, before anyone says yes. */
    public function show(Request $request, string $token)
    {
        $invite = $this->link($token)->first();

        if (! $invite || ! $this->sameWorld($invite, $request->user())) {
            return response()->view('family.expired', status: 404);
        }

        return view('family.accept', [
            'token' => $token,
            'invite' => $invite,
            'person' => $invite->person,
            'already' => $invite->person->levelFor($request->user()),
            'ownLink' => $this->isOwnLink($invite, $request->user()),
            'helpers' => $this->helpers($invite, $request->user()),
        ]);
    }

    public function accept(Request $request, string $token)
    {
        $user = $request->user();

        $person = DB::transaction(function () use ($request, $token, $user) {
            // Lock the row, so that one link can never be used twice at the same moment.
            $invite = $this->link($token)->lockForUpdate()->first();
            abort_if(! $invite || ! $this->sameWorld($invite, $user), 404);

            $invite->update(['used_at' => now()]);
            $person = $invite->person;

            if ($invite->kind === 'owner') {
                abort_if($person->owner_id !== null || $this->isOwnLink($invite, $user), 403);
                $this->handOver($request, $invite, $user);
            } elseif ($person->levelFor($user) === null) {
                $person->accesses()->create(['user_id' => $user->id, 'level' => $invite->level]);
                $person->log('access.'.$invite->level, $user->name);
            }

            return $person;
        }, attempts: 3);

        return redirect()->route('today', $person)->with('done', __('Done. This is the profile.'));
    }

    /** The link with this token, when it still works. */
    private function link(string $token): Builder
    {
        return Invite::open()->where('token_hash', hash('sha256', $token));
    }

    /** The real owner arrives and chooses again who may see the profile. Old permissions end here. */
    private function handOver(Request $request, Invite $invite, User $owner): void
    {
        $choices = $request->validate(['level' => ['array'], 'level.*' => ['in:manage,view,none']])['level'] ?? [];
        $helpers = $this->helpers($invite, $owner);
        $person = $invite->person;

        $person->accesses()->delete();
        $person->invites()->whereNull('used_at')->delete();     // links made before this moment end as well
        $person->forceFill(['owner_id' => $owner->id, 'is_sample' => false])->save();       // not an example any more: "Remove the example" must not delete it
        $person->log('owner.joined', $owner->name);

        foreach ($helpers as $helper) {
            $level = $choices[$helper->id] ?? 'none';

            if ($level !== 'none') {
                $person->accesses()->create(['user_id' => $helper->id, 'level' => $level]);
                $person->log('access.'.$level, $helper->name);
            }
        }
    }

    /** Everyone who looked after the profile until now: the maker of the link and all with a permission. */
    private function helpers(Invite $invite, User $owner): Collection
    {
        $users = $invite->person->accesses()->with('user')->get()->pluck('user');

        return $users->push($invite->creator)->unique('id')->where('id', '!=', $owner->id);
    }

    /** The owner link is for the phone of the owner. The son can not become his father by trying it out. */
    private function isOwnLink(Invite $invite, User $user): bool
    {
        return $invite->kind === 'owner' && $invite->created_by === $user->id;
    }

    /** Practice accounts and real accounts never share a profile. */
    private function sameWorld(Invite $invite, User $user): bool
    {
        return $invite->creator->demo_room === $user->demo_room;
    }
}
