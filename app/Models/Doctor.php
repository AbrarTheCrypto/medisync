<?php

namespace App\Models;

use App\Support\SampleDoctors;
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
        return __('Dr.').' '.preg_replace('/^(dr|ডা)[ঃ.:\s]+/iu', '', $this->name());
    }

    public function name(): string
    {
        return $this->words($this->user->name);
    }

    /** Heart, Shapla Hospital, Dhaka */
    public function place(bool $hospital = true): string
    {
        return implode(', ', array_filter([__($this->specialty), $hospital ? $this->words($this->hospital) : null, $this->words($this->district)]));
    }

    /** Invented, and the app answers for this doctor: see SampleDoctors. */
    public function isSample(): bool
    {
        return $this->certificate === SampleDoctors::MARK && $this->user->demo_room === null;
    }

    /** Only our own invented names are translated. What a real doctor has typed stays as it is. */
    private function words(string $text): string
    {
        return $this->isSample() ? __($text) : $text;
    }
}
