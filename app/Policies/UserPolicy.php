<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Support\Facades\Gate;

class UserPolicy
{
    public function ban(User $actor, User $target): bool
    {
        return Gate::forUser($actor)->allows('moderate')
            && $actor->isNot($target)
            && ! $target->isAdmin();
    }

    public function unban(User $actor, User $target): bool
    {
        return Gate::forUser($actor)->allows('moderate');
    }
}