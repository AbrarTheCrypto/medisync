<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Doctor extends Model
{
    public const SPECIALTIES = ['Medicine', 'Heart', 'Diabetes', 'Kidney', 'Brain and nerves', 'Women\'s health', 'Children', 'Other'];

    public const STATUSES = ['verified', 'pending', 'rejected', 'suspended'];

    protected $fillable = ['bmdc_no', 'specialty', 'hospital', 'district', 'certificate'];   // status is set by the admin only

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function checkups()
    {
        return $this->hasMany(Checkup::class);
    }

    public function complaints()
    {
        return $this->hasMany(Complaint::class);
    }

    /** Demo visitors see only the doctors of their own demo room, real users only real doctors. */
    public static function visibleTo(User $user): Builder
    {
        return self::whereRelation('user', 'demo_room', $user->demo_room)->with([
            'user',
            'checkups:id,doctor_id,status,created_at,updated_at,answered_at',        // for the score, without the question and the advice
            'complaints:id,doctor_id,status',
        ]);
    }

    /** The BMDC number to compare: A-12345 and a12345 are the same one. */
    public function number(): string
    {
        return self::plain($this->bmdc_no);
    }

    private static function plain(string $number): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $number));
    }

    /** Is this text a part of the name or of the BMDC number? */
    public function matches(string $text): bool
    {
        $number = self::plain(latinDigits($text));

        return mb_stripos($this->displayName(), $text) !== false || ($number !== '' && str_contains($this->number(), $number));
    }

    public function displayName(): string
    {
        return __('Dr.').' '.preg_replace('/^(dr|ডা)[ঃ.:\s]+/iu', '', $this->user->name);
    }
}
