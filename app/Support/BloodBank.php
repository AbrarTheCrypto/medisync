<?php

namespace App\Support;

use App\Models\BloodRequest;
use App\Models\Donor;
use Illuminate\Database\Eloquent\Builder;

/** The rules of the blood bank: who is asked, how long a donor rests, and the phone numbers of real blood banks. */
class BloodBank
{
    /** Four months from one time to the next */
    public const REST_DAYS = 120;

    public const AGE = [18, 60];

    public const KILOS = 50;

    /** One account may have so many open requests, and make so many new ones in 24 hours. */
    public const OPEN = 3;

    public const A_DAY = 5;

    /** Only numbers that were checked: ['name' => '', 'place' => '', 'phone' => '', 'source' => 'https://'] */
    public const BANKS = [];

    /** Where the chart and the list "Before you give" come from: 'Name' => 'https://' */
    public const SOURCES = [];

    /**
     * The donors who can help: the group fits, the same district, ready, and the last time is long enough ago.
     * Practice rooms and the real site never meet (demo_room). requestsFor() is the same rule from the other side.
     */
    public static function donorsFor(BloodRequest $request): Builder
    {
        return Donor::whereIn('blood_group', BloodGroup::canReceiveFrom($request->blood_group))
            ->where('district', $request->district)
            ->where('user_id', '!=', $request->user_id)
            ->whereRelation('user', 'demo_room', $request->user->demo_room)
            ->where('is_ready', true)
            ->where(fn ($q) => $q->whereNull('last_given_on')->orWhere('last_given_on', '<=', today()->subDays(self::REST_DAYS)->toDateString()));
    }

    /** The open requests that this donor can help with right now */
    public static function requestsFor(Donor $donor): Builder
    {
        return BloodRequest::open()
            ->whereIn('blood_group', BloodGroup::canGiveTo($donor->blood_group))
            ->where('district', $donor->district)
            ->where('user_id', '!=', $donor->user_id)
            ->whereRelation('user', 'demo_room', $donor->user->demo_room)
            ->unless($donor->canGiveNow(), fn ($q) => $q->whereKey([]));             // a donor who rests is not asked at all
    }

    /** The 64 districts, sorted, with the name in the language of the page: ['Bogura' => 'বগুড়া', ...] */
    public static function districts(): array
    {
        $names = require resource_path('districts.php');
        $names = isBangla() ? $names : array_combine(array_keys($names), array_keys($names));
        asort($names);

        return $names;
    }
}
