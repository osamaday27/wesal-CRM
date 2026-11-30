<?php

namespace App\Policies;

class LeaveBalancePolicy extends PermissionPolicy
{
    protected function prefix(): string
    {
        return 'leaves';
    }
}
