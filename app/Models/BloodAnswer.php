<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** "I can give". As long as this row is there, both sides see each other's phone number. */
class BloodAnswer extends Model
{
    protected $fillable = ['donor_id'];

    public function donor()
    {
        return $this->belongsTo(Donor::class);
    }
}
