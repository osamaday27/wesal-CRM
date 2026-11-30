<?php

namespace App\Policies;

class EmployeePolicy extends PermissionPolicy
{
    protected function prefix(): string
    {
        return 'employee';
    }
}
