<?php

namespace App\Models;

use App\Support\BloodPressure;
use App\Support\BloodSugar;
use App\Support\FirstAid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

class Reading extends Model
{
    protected $fillable = ['added_by', 'type', 'systolic', 'diastolic', 'pulse', 'value', 'context', 'note', 'taken_at'];

    protected function casts(): array
    {
        return ['systolic' => 'integer', 'diastolic' => 'integer', 'pulse' => 'integer', 'value' => 'float', 'taken_at' => 'datetime'];
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    /** What the number means: normal, raised, high1, high2, severe, low, or sugar-low and so on. Weight and symptoms have no group. */
    public function group(): ?string
    {
        return match ($this->type) {
            'bp' => BloodPressure::group($this->systolic, $this->diastolic),
            'sugar' => BloodSugar::group($this->value, $this->context),
            default => null,
        };
    }

    /** What to do now, at home and later. The texts are in resources/steps.php. */
    public function steps(): object
    {
        $steps = FirstAid::steps($this->group());

        if ($this->firstTry()) {                             // the lines in "once" tell people to wait and measure again
            $steps->now = Arr::except($steps->now, $steps->once ?? []) ?: [$steps->later];
        }

        return $steps;
    }

    /** When to measure again, for example 15 minutes after a low sugar. Null when nobody has to. */
    public function measureAgainAt(): ?Carbon
    {
        $minutes = $this->group() ? $this->steps()->again : null;

        if ($minutes === null) {
            return null;
        }

        $at = $this->taken_at->copy()->addMinutes($minutes);
        $isLongAgo = $at->lt(now()->subHours(2));
        // Four hours after a high sugar can be at night. Then the steps say: measure in the morning.
        $isAtNight = $minutes === 240 && ($at->hour < 6 || $at->hour >= 23);

        return $isLongAgo || $isAtNight || $this->firstTry() ? null : $at;
    }

    /** The pressure within the hour before this one. Two of them together say more than one. */
    public function firstTry(): ?self
    {
        if ($this->type !== 'bp') {
            return null;                                     // a low sugar is measured until it is fine again
        }

        // Two in the same minute: the one that was written first comes first.
        $first = self::where('person_id', $this->person_id)->where('type', 'bp')
            ->whereBetween('taken_at', [$this->taken_at->copy()->subHour(), $this->taken_at])
            ->where(fn ($query) => $query->where('taken_at', '<', $this->taken_at)->orWhere('id', '<', $this->id))
            ->latest('taken_at')->latest('id')->first();

        // A better number before does not make a bad one harmless: the bad one has to be measured again.
        if ($first && FirstAid::steps($this->group())->again && $this->isWorseThan($first)) {
            return null;
        }

        return $first;
    }

    /** Low after a pressure that was not low, or a higher group than before */
    private function isWorseThan(self $first): bool
    {
        $rank = array_flip(BloodPressure::GROUPS);           // low is 0, severe is 5

        return $this->group() === 'low' ? $first->group() !== 'low' : $rank[$this->group()] > $rank[$first->group()];
    }

    /** At rest. The two limits are our own careful choice. */
    public function hasOddPulse(): bool
    {
        return $this->pulse !== null && ($this->pulse < 50 || $this->pulse > 120);
    }

    public function atTarget(Person $person): bool
    {
        return $person->isBelowTarget($this->systolic, $this->diastolic);
    }

    /** 135/85 or 6.4 mmol/L */
    public function inWords(): string
    {
        return match ($this->type) {
            'bp' => num($this->systolic.'/'.$this->diastolic),
            'sugar' => num($this->value).' mmol/L',
            'weight' => num($this->value).' '.__('kg'),
            default => $this->note,
        };
    }

    /** What the JSON answers contain. Only these fields, never the account of the person who wrote it. */
    public function forApi(): array
    {
        return [
            ...$this->only('id', 'type', 'systolic', 'diastolic', 'pulse', 'value', 'context', 'note'),
            'taken_at' => $this->taken_at->toIso8601String(),
            'group' => $this->group(),
            'measure_again_at' => $this->measureAgainAt()?->toIso8601String(),
        ];
    }
}
