<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Doctor;
use App\Models\Dose;
use App\Models\Person;
use App\Models\Reading;
use App\Models\User;
use App\Support\SystemCheck;
use App\Support\Tally;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** How the site is doing: the checks, and numbers that only count rows. No name and no value of a reading is read here. */
class AdminSystemController extends Controller
{
    public const DAYS = 14;

    public function __invoke(Request $request)
    {
        $admin = $request->user();
        $accounts = User::visibleTo($admin);
        $people = Person::where('is_sample', false)->whereRelation('creator', 'demo_room', $admin->demo_room);
        $days = $this->entries($people);

        return view('admin.system', [
            'checks' => SystemCheck::for($admin),
            'days' => $days,
            'numbers' => [
                __('Family accounts') => (clone $accounts)->where('role', 'member')->count(),
                __('Profiles') => $people->count(),
                __('Verified doctors') => Doctor::visibleTo($admin)->where('status', 'verified')->count(),
                __('Active in the last 7 days') => (clone $accounts)->where('seen_on', '>=', today()->subDays(6)->toDateString())->count(),
                __('Phones with reminders') => Device::whereIn('user_id', (clone $accounts)->select('id'))->count(),
                __('Entries today') => $days->first()->entries,
                ...($admin->demo_room ? [] : $this->visitors()),
            ],
        ]);
    }

    /** From "Use it now" to an account: how many visitors of the last seven days went this way. */
    private function visitors(): array
    {
        return [
            __('Tried it without an account, 7 days') => Tally::of('guests', 7),
            __('Opened an account after that, 7 days') => Tally::of('joined', 7),
            __('Opened an account at once, 7 days') => Tally::of('new', 7),
        ];
    }

    /** How many readings and taken medicines these people saved on each of the last days, today first. */
    private function entries(Builder $people): Collection
    {
        $count = fn (string $table) => $table::whereIn('person_id', (clone $people)->select('id'))
            ->where('created_at', '>=', today()->subDays(self::DAYS - 1))
            ->selectRaw('date(created_at) as day, count(*) as entries')->groupBy('day')->pluck('entries', 'day');
        [$readings, $doses] = [$count(Reading::class), $count(Dose::class)];

        return collect(range(0, self::DAYS - 1))->map(function ($ago) use ($readings, $doses) {
            $day = today()->subDays($ago);
            $date = $day->toDateString();

            return (object) ['day' => $day, 'entries' => ($readings[$date] ?? 0) + ($doses[$date] ?? 0)];
        });
    }
}
