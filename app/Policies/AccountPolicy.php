<?php

namespace App\Policies;

class AccountPolicy extends PermissionPolicy
{
    protected function prefix(): string
    {
        return 'finance';
    }
}
