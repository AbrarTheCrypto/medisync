<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One time that tablets were bought or counted: how many were there before and after. */
class StockEntry extends Model
{
    protected $fillable = ['user_id', 'kind', 'before', 'after'];

    protected function casts(): array
    {
        return ['before' => 'float', 'after' => 'float'];
    }

    public function medicine()
    {
        return $this->belongsTo(Medicine::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
