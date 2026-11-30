<?php

namespace App\Policies;

use App\User;

/** Payroll is restricted to holders of "employee-salary". */
class SalaryPolicy extends PermissionPolicy
{
    protected function prefix(): string
    {
        return 'employee';
    }

    protected function allows(User $user, string $action): bool
    {
        return $this->has($user, 'employee-salary');
    }
}
