<?php

namespace App\Policies;

use App\User;

class UserPolicy extends PermissionPolicy
{
    protected function prefix(): string
    {
        return 'users';
    }

    public function delete(User $user, $target = null): bool
    {
        return parent::delete($user) && ! ($target instanceof User && $target->is($user));
    }
}
