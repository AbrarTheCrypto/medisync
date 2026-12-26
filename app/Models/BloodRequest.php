<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Somebody needs blood */
class BloodRequest extends Model
{
    protected $fillable = ['blood_group', 'bags', 'hospital', 'district', 'needed_on', 'phone', 'note'];

    protected function casts(): array
    {
        return ['needed_on' => 'date:Y-m-d', 'closed_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function answers()
    {
        return $this->hasMany(BloodAnswer::class);
    }

    /** Nobody closed it, and the day has not passed. */
    public function scopeOpen(Builder $query): void
    {
        $query->whereNull('closed_at')->where('needed_on', '>=', today()->toDateString());
    }
}
