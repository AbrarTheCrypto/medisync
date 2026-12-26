<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Checkup extends Model
{
    /** A doctor can read the report for this long, or until the family closes the check-up. */
    public const OPEN_DAYS = 30;

    protected $fillable = [
        'person_id', 'doctor_id', 'asked_by', 'question', 'status', 'advice',
        'next_visit', 'seen_at', 'answered_at',
    ];

    protected function casts(): array
    {
        return ['seen_at' => 'datetime', 'answered_at' => 'datetime', 'next_visit' => 'date'];
    }

    public function person()
    {
        return $this->belongsTo(Person::class);
    }

    public function doctor()
    {
        return $this->belongsTo(Doctor::class);
    }

    public function asker()
    {
        return $this->belongsTo(User::class, 'asked_by');
    }

    public function doctorName(): string
    {
        return $this->doctor?->displayName() ?? __('A doctor');
    }

    public function isOpen(): bool
    {
        return $this->status !== 'closed' && $this->created_at->gt(now()->subDays(self::OPEN_DAYS));
    }
}
