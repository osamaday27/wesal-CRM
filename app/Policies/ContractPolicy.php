<?php

namespace App\Policies;

class ContractPolicy extends PermissionPolicy
{
    protected function prefix(): string
    {
        return 'contract';
    }
}
