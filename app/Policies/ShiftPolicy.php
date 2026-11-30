<?php

namespace App\Policies;

use App\User;

class ShiftPolicy extends PermissionPolicy
{
    protected function prefix(): string
    {
        return 'employee';
    }

    protected function allows(User $user, string $action): bool
    {
        return $this->has($user, 'employee-shift');
    }
}
