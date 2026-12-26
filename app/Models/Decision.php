<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** One line in the log of the admins: who decided what, about whom and why. */
class Decision extends Model
{
    protected $fillable = ['admin_id', 'demo_room', 'action', 'about', 'note'];

    public function admin()
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    /** $about is a name. It is written down as it is now, so the line stays readable when the account is gone. */
    public static function log(string $action, string $about, ?string $note = null): self
    {
        return self::create([
            'admin_id' => auth()->id(), 'demo_room' => auth()->user()->demo_room, 'action' => $action, 'about' => $about, 'note' => $note,
        ]);
    }

    /** Demo visitors see only the lines of their own demo room, the real admins only real ones. */
    public static function visibleTo(User $admin): Builder
    {
        return self::with('admin')->where('demo_room', $admin->demo_room);
    }

    /** For the message after the click and for the log. */
    public function inWords(): string
    {
        return __([
            'verified' => 'Doctor verified', 'rejected' => 'Papers sent back', 'suspended' => 'Doctor suspended', 'returned' => 'Doctor brought back',
            'upheld' => 'Complaint was right', 'dismissed' => 'Complaint was not right',
            'blocked' => 'Account blocked', 'unblocked' => 'Account opened again',
        ][$this->action]);
    }
}
