<?php

namespace App\Support;

use App\Models\BloodRequest;
use App\Models\Donor;
use Illuminate\Database\Eloquent\Builder;

/** The rules of the blood bank: who is asked, how long a donor rests, and the phone numbers of real blood banks. */
class BloodBank
{
    /** Four months from one time to the next. The WHO says 12 weeks for men and 16 weeks for women, this is safe for both. */
    public const REST_DAYS = 120;

    public const AGE = [18, 60];

    public const KILOS = 50;

    /** One account may have so many open requests, and make so many new ones in 24 hours. */
    public const OPEN = 3;

    public const A_DAY = 5;

    /** Numbers from the own pages of these blood banks, looked up on 27 December 2026 */
    public const BANKS = [
        ['phone' => '01811458537', 'source' => 'https://bdrcs.org/donate-blood',
            'en' => ['Red Crescent Blood Center', '7/5 Aurangzeb Road, Mohammadpur, Dhaka'],
            'bn' => ['রেড ক্রিসেন্ট ব্লাড সেন্টার', '৭/৫ আওরঙ্গজেব রোড, মোহাম্মদপুর, ঢাকা']],
        ['phone' => '01811458536', 'source' => 'https://bdrcs.org/donate-blood',
            'en' => ['Holy Family Red Crescent Blood Center', '1 Eskaton Garden Road, Dhaka'],
            'bn' => ['হলি ফ্যামিলি রেড ক্রিসেন্ট ব্লাড সেন্টার', '১ ইস্কাটন গার্ডেন রোড, ঢাকা']],
        ['phone' => '01714010869', 'source' => 'https://blood.quantummethod.org.bd',
            'en' => ['Quantum Blood Lab', '31/V Shilpacharya Zainul Abedin Sarak, Shantinagar, Dhaka'],
            'bn' => ['কোয়ান্টাম ব্লাড ল্যাব', '৩১/ভি শিল্পাচার্য জয়নুল আবেদিন সড়ক, শান্তিনগর, ঢাকা']],
        ['phone' => '01534982674', 'source' => 'https://badhan.org/contact-us',
            'en' => ['Badhan, central office', 'TSC, University of Dhaka, 6 to 9 in the evening'],
            'bn' => ['বাঁধন, কেন্দ্রীয় কার্যালয়', 'টিএসসি, ঢাকা বিশ্ববিদ্যালয়, সন্ধ্যা ৬টা থেকে রাত ৯টা']],
    ];

    /** Where the chart and the list "Before you give" come from: 'Name' => 'https://' */
    public const SOURCES = ['WHO' => 'https://www.who.int/campaigns/world-blood-donor-day/who-can-give-blood', 'BDRCS' => 'https://bdrcs.org/donate-blood'];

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
