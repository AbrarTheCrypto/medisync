<?php

namespace App\Support;

use App\Models\Activity;
use App\Models\Checkup;
use App\Models\Dose;
use App\Models\Medicine;
use App\Models\Person;
use App\Models\Reading;
use App\Models\StockEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Everybody can use the app at once, without a name, an email address or a password. Such a visitor gets a temporary account:
 *   start()  makes it, with the example family in it. It has no password, so nobody can log in to it.
 *   SignUp   when he opens an account, the same row gets his name and his address. So everything he has written stays.
 *   move()   when he has an account already, the profiles he has made move there.
 *   clean()  every hour: what nobody has used since yesterday is deleted.
 */
class Guest
{
    /** More are never kept, the oldest go first. One address can start 300 a day, so it can not push out all others. */
    public const MOST = 1000;

    public static function start(): User
    {
        $guest = new User(['name' => __('Guest'), 'email' => Str::lower(Str::random(24)).User::GUEST]);
        $guest->forceFill(['role' => 'member', 'seen_on' => today()])->save();
        SampleFamily::for($guest);
        Tally::add('guests');

        return $guest;
    }

    /** The visitor of this request, if he is here without an account. */
    public static function current(): ?User
    {
        $user = auth()->user();

        return $user?->isGuest() ? $user : null;
    }

    /** Profiles that he has made himself. The example does not count. */
    public static function profiles(User $guest): int
    {
        return Person::where('created_by', $guest->id)->where('is_sample', false)->count();
    }

    /** Readings and medicines that he has written into his own profiles */
    public static function written(User $guest): int
    {
        $people = Person::where('created_by', $guest->id)->where('is_sample', false)->pluck('id');

        return $people->isEmpty() ? 0 : Reading::whereIn('person_id', $people)->count() + Medicine::whereIn('person_id', $people)->count();
    }

    /** Moves these profiles with everything in them to an account. Returns how many. The example family goes with the temporary account. */
    public static function move(User $guest, User $user): int
    {
        return DB::transaction(function () use ($guest, $user) {
            $people = Person::where('created_by', $guest->id)->where('is_sample', false)->pluck('id');

            if ($user->role === 'member' && $people->isNotEmpty()) {
                foreach ([[Reading::class, 'added_by'], [Dose::class, 'marked_by'], [Checkup::class, 'asked_by'], [Activity::class, 'user_id']] as [$table, $who]) {
                    $table::whereIn('person_id', $people)->where($who, $guest->id)->toBase()->update([$who => $user->id]);
                }
                StockEntry::where('user_id', $guest->id)->toBase()->update(['user_id' => $user->id]);
                Person::whereIn('id', $people)->where('owner_id', $guest->id)->toBase()->update(['owner_id' => $user->id]);
                Person::whereIn('id', $people)->toBase()->update(['created_by' => $user->id]);
            }

            $guest->delete();

            return $user->role === 'member' ? $people->count() : 0;
        });
    }

    public static function clean(): int
    {
        $guests = fn () => User::where('email', 'like', '%'.User::GUEST);
        $gone = $guests()->where('seen_on', '<', today()->subDay()->toDateString())->delete();
        $tooMany = $guests()->count() - self::MOST;

        return $gone + ($tooMany > 0 ? User::whereIn('id', $guests()->oldest('id')->limit($tooMany)->pluck('id'))->delete() : 0);
    }
}
