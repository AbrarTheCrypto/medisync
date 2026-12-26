<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Dose extends Model
{
    protected $fillable = ['medicine_id', 'person_id', 'marked_by', 'date', 'slot', 'used'];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',                          // only the day: SQLite would store 00:00:00 with it and find nothing
            'used' => 'float',
        ];
    }

    public function marker()
    {
        return $this->belongsTo(User::class, 'marked_by');
    }
}
