<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Model;

abstract class Controller
{
    /**
     * On a slow line somebody taps twice, or the answer gets lost and the form is sent again.
     * The same words within a minute are the same thing, so the row that was just saved is used again.
     */
    protected function justSaved($rows, array $words): ?Model
    {
        return $rows->where($words)->where('created_at', '>', now()->subMinute())->first();
    }
}
