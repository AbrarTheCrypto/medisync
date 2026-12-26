<?php

namespace App\Policies;

use App\Models\Person;
use App\Models\User;

/**
 * Who may open a health profile. Every route about a person checks one of these.
 *
 *   view    read everything
 *   manage  also add readings and medicines, and ask a doctor
 *   own     also decide who else can see the profile
 */
class PersonPolicy
{
    public function view(User $user, Person $person): bool
    {
        return $person->levelFor($user) !== null;
    }

    public function manage(User $user, Person $person): bool
    {
        return in_array($person->levelFor($user), ['manage', 'owner'], true);
    }

    public function own(User $user, Person $person): bool
    {
        return $person->levelFor($user) === 'owner';
    }
}
