<?php

namespace App\Models;

use App\Support\BloodBank;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** The donor card of an account */
class Donor extends Model
{
    protected $fillable = ['blood_group', 'district', 'phone', 'last_given_on', 'is_ready'];

    protected $attributes = ['is_ready' => true];

    protected function casts(): array
    {
        return ['last_given_on' => 'date:Y-m-d', 'is_ready' => 'boolean'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function answers()
    {
        return $this->hasMany(BloodAnswer::class);
    }

    /** The day from which this donor can give again, or null when that day is here already. */
    public function restsUntil(): ?Carbon
    {
        $day = $this->last_given_on?->copy()->addDays(BloodBank::REST_DAYS);

        return $day?->isFuture() ? $day : null;
    }

    public function canGiveNow(): bool
    {
        return $this->is_ready && $this->restsUntil() === null;
    }
}
