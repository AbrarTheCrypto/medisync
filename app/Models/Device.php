<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A phone or computer that said yes to reminders. The address belongs to the push service of its browser. */
class Device extends Model
{
    protected $fillable = ['address', 'address_hash'];
}
