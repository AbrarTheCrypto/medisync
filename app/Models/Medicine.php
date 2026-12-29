<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class Medicine extends Model
{
    public const SHAPES = ['round', 'oval', 'capsule'];

    public const COLOURS = ['white', 'yellow', 'orange', 'pink', 'red', 'blue', 'green', 'brown'];

    public const FOOD = ['any', 'before', 'after', 'with', 'empty'];

    /** Days from one dose to the next: daily, every other day, weekly, every 30 days */
    public const EVERY = [1, 2, 7, 30];

    protected $fillable = [
        'name', 'morning', 'noon', 'evening', 'night', 'every',
        'food', 'shape', 'colour', 'stock', 'expires_on', 'starts_at', 'ends_at', 'stopped_at',
    ];

    protected $attributes = ['every' => 1];

    protected function casts(): array
    {
        return [
            'morning' => 'float', 'noon' => 'float', 'evening' => 'float', 'night' => 'float', 'every' => 'integer',
            'stock' => 'float', 'expires_on' => 'date:Y-m-d', 'starts_at' => 'datetime', 'ends_at' => 'datetime', 'stopped_at' => 'datetime',
        ];
    }

    public function doses()
    {
        return $this->hasMany(Dose::class);
    }

    public function stockEntries()
    {
        return $this->hasMany(StockEntry::class);
    }

    /** Is there a tablet to take at this moment? $at is a day together with the time of the slot. */
    public function isPlanned(Carbon $at, string $slot): bool
    {
        return $this->{$slot} > 0
            && $at->gte($this->starts_at)
            && ($this->ends_at === null || $at->lt($this->ends_at))
            && ($this->stopped_at === null || $at->lt($this->stopped_at->copy()->startOfDay()))
            && $this->isItsDay($at);
    }

    /** A weekly medicine that started on a Friday is taken on Fridays. */
    public function isItsDay(Carbon $day): bool
    {
        $days = $this->starts_at->copy()->startOfDay()->diffInDays($day->copy()->startOfDay());

        return (int) round($days) % $this->every === 0;
    }

    /** The next day on which it is taken, today included. */
    public function nextDay(): Carbon
    {
        $day = $this->starts_at->copy()->startOfDay()->max(today());

        while (! $this->isItsDay($day)) {
            $day->addDay();
        }

        return $day;
    }

    /** The day of the last tablet of a course */
    public function lastDay(Person $person): ?Carbon
    {
        $day = $this->ends_at?->copy();
        $hasTablet = fn ($slot) => $this->isPlanned($day->copy()->setTimeFromTimeString($person->timeOf($slot)), $slot);

        while ($day?->gt($this->starts_at) && ! array_filter(Person::SLOTS, $hasTablet)) {
            $day->subDay();
        }

        return $day;
    }

    /** "For how many days?" */
    public function courseDays(): ?int
    {
        return $this->ends_at ? (int) round($this->starts_at->diffInDays($this->ends_at)) : null;
    }

    public function hasEnded(): bool
    {
        return $this->stopped_at !== null || (bool) $this->ends_at?->isPast();
    }

    /** The short form that is on every prescription: 1+0+1, or 1+0+1+1 when there is an evening dose. */
    public function tablets(): string
    {
        $parts = $this->evening > 0
            ? [$this->morning, $this->noon, $this->evening, $this->night]
            : [$this->morning, $this->noon, $this->night];

        return implode('+', array_map('units', $parts));
    }

    /** Together with the rhythm: 0+1+0, once a week */
    public function dose(): string
    {
        return $this->tablets().($this->every > 1 ? ', '.__('every.'.$this->every) : '');
    }
}
