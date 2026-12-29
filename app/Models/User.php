<?php

namespace App\Models;

use App\Mail\Letter;
use App\Support\Post;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['name', 'email', 'password', 'easy'];        // role is never filled from a form

    protected $hidden = ['password', 'remember_token', 'google_id'];

    /** The end of the address of somebody who uses the app without an account (Support/Guest). No mail can go there. */
    public const GUEST = '@guest.invalid';

    protected function casts(): array
    {
        return ['password' => 'hashed', 'easy' => 'boolean', 'blocked_at' => 'datetime', 'seen_on' => 'date', 'email_verified_at' => 'datetime'];
    }

    /** Arif@Example.com and arif@example.com are the same person. */
    public function setEmailAttribute(string $email): void
    {
        $this->attributes['email'] = mb_strtolower($email);
    }

    public function isGuest(): bool
    {
        return str_ends_with($this->email, self::GUEST);
    }

    /** May this account reach other people? Its address has to be proven, by a code or by Google. Without a mail service nobody can prove one. */
    public function isKnown(): bool
    {
        return ! $this->isGuest() && ($this->email_verified_at || $this->demo_room || ! Post::works());
    }

    /** Laravel calls this for "forgot password". */
    public function sendPasswordResetNotification($token): void
    {
        Post::send($this->email, Letter::newPassword(route('password.reset', ['token' => $token, 'email' => $this->email])));
    }

    public function doctor()
    {
        return $this->hasOne(Doctor::class);
    }

    /** The card of somebody who can give blood */
    public function donor()
    {
        return $this->hasOne(Donor::class);
    }

    public function bloodRequests()
    {
        return $this->hasMany(BloodRequest::class);
    }

    /** Phones that want reminders */
    public function devices()
    {
        return $this->hasMany(Device::class);
    }

    /** The accounts of families and doctors that this admin may see and block. Never another admin or a guest, and in a demo room only its own people. */
    public static function visibleTo(User $admin): Builder
    {
        return self::where('demo_room', $admin->demo_room)->where('role', '!=', 'admin')->where('email', 'not like', '%'.self::GUEST);
    }

    /** a***@example.com: enough to recognise an address, too little to write to it. */
    public function maskedEmail(): string
    {
        return preg_replace('/^(.).*@/u', '$1***@', $this->email);
    }

    /** Md. Karim Rahman is Karim. A donor and a family see only this part of the name. */
    public function firstName(): string
    {
        return strtok(preg_replace('/^((md|mst|mrs?|মো|মোছা|মোসা)[ঃ.:\s]+)+/iu', '', $this->name) ?: $this->name, ' ');
    }

    /** Everyone this user may see: their own profile, profiles they created, and profiles shared with them. */
    public function people(): Builder
    {
        return Person::with('accesses')
            ->where(fn ($q) => $q
                ->where('owner_id', $this->id)
                ->orWhere(fn ($q) => $q->whereNull('owner_id')->where('created_by', $this->id))
                ->orWhereIn('id', Access::where('user_id', $this->id)->pluck('person_id')))
            ->orderBy('is_sample')->orderBy('id');           // the own family first, then the example
    }

    /** The same list for the menu and for the Today page, asked only once. */
    public function family(): Collection
    {
        return once(fn () => $this->people()->get());
    }

    /** The first page after login. */
    public function homeUrl(): string
    {
        return route(match ($this->role) {
            'doctor' => 'desk',
            'admin' => 'admin',
            default => 'app',
        });
    }
}
