<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Person extends Model
{
    /** The four times of day used everywhere in the app. */
    public const SLOTS = ['morning', 'noon', 'evening', 'night'];

    protected $table = 'people';

    protected $fillable = [
        'name', 'relation', 'birth_year', 'sex', 'blood_group', 'conditions', 'allergies',
        'target_systolic', 'target_diastolic', 'morning_time', 'noon_time', 'evening_time', 'night_time',
    ];

    /** A usual day at home. The family can change the times on the alarm page. */
    protected $attributes = [
        'target_systolic' => 130, 'target_diastolic' => 80,
        'morning_time' => '08:00', 'noon_time' => '14:00', 'evening_time' => '18:00', 'night_time' => '22:00',
    ];

    protected function casts(): array
    {
        return ['is_sample' => 'boolean'];
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function accesses()
    {
        return $this->hasMany(Access::class);
    }

    public function invites()
    {
        return $this->hasMany(Invite::class);
    }

    public function readings()
    {
        return $this->hasMany(Reading::class)->orderByDesc('taken_at')->orderByDesc('id');
    }

    /** Without the ones that were stopped and the courses that are over */
    public function currentMedicines()
    {
        return $this->medicines->reject(fn ($medicine) => $medicine->hasEnded());
    }

    /** The last days, today included, the newest first. More than 1000 readings are never needed on one page. */
    public function recentReadings(int $days)
    {
        return $this->readings()->where('taken_at', '>=', today()->subDays($days - 1))->limit(1000);
    }

    /** One query for the last pressure of the whole family */
    public function lastPressure()
    {
        return $this->hasOne(Reading::class)->ofMany(['taken_at' => 'max', 'id' => 'max'], fn ($q) => $q->where('type', 'bp'));
    }

    public function medicines()
    {
        return $this->hasMany(Medicine::class)->orderBy('id');
    }

    public function doses()
    {
        return $this->hasMany(Dose::class);
    }

    /** What was bought and counted, for all medicines together */
    public function stockEntries()
    {
        return $this->hasManyThrough(StockEntry::class, Medicine::class)->latest('stock_entries.id');
    }

    public function checkups()
    {
        return $this->hasMany(Checkup::class)->latest('id');
    }

    public function contacts()
    {
        return $this->hasMany(Contact::class);
    }

    public function activities()
    {
        return $this->hasMany(Activity::class)->latest('id');
    }

    /**
     * What may this user do here? 'owner', 'manage', 'view' or null for nothing.
     * Every permission check in the app ends up in this one method.
     */
    public function levelFor(User $user): ?string
    {
        if ($this->owner_id === $user->id) {
            return 'owner';
        }

        // No account yet: the person who made the profile looks after it.
        if ($this->owner_id === null && $this->created_by === $user->id) {
            return 'owner';
        }

        return $this->accesses->firstWhere('user_id', $user->id)?->level;
    }

    /** "Me" on one's own profile, otherwise the place in the family. */
    public function relationTo(User $user): string
    {
        if ($this->is_sample) {
            return __('Example');
        }

        if ($this->owner_id === $user->id) {
            return __('Me');
        }

        return in_array($this->relation, ['Me', 'Other', null], true) ? __('Family') : __($this->relation);
    }

    /** For alarms and reminders. Abbu and Ammu are called that at home, all others by the first words of their name: a phone shows only one line. */
    public function shortName(): string
    {
        return in_array($this->relation, ['Father', 'Mother'], true) ? __($this->relation) : Str::limit($this->name, 30, '', preserveWords: true);
    }

    public function timeOf(string $slot): string
    {
        return $this->{$slot.'_time'};
    }

    /** Is this pressure below the target that the doctor gave? */
    public function isBelowTarget(int $systolic, int $diastolic): bool
    {
        return $systolic < $this->target_systolic && $diastolic < $this->target_diastolic;
    }

    public function age(): ?int
    {
        return $this->birth_year ? now()->year - $this->birth_year : null;
    }

    /** One line for the report and the emergency card: "60 years, male" */
    public function about(): string
    {
        return implode(', ', array_filter([
            $this->age() ? __(':n years', ['n' => num($this->age())]) : null,
            $this->sex ? __('sex.'.$this->sex) : null,
        ]));
    }

    /** Two phones at the same moment: the second one waits, so that no tap is lost or counted twice. */
    public function oneAtATime(callable $work): mixed
    {
        return DB::transaction(function () use ($work) {
            self::whereKey($this->id)->touch();              // who writes to this row first goes first, in every database

            return $work();
        });
    }

    /** Write one line in the profile's history. */
    public function log(string $action, ?string $detail = null): void
    {
        $this->activities()->create(['user_id' => auth()->id(), 'action' => $action, 'detail' => $detail]);
    }
}
