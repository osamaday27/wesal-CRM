<?php

namespace App\Policies;

class TransactionPolicy extends PermissionPolicy
{
    protected function prefix(): string
    {
        return 'finance';
    }
}
