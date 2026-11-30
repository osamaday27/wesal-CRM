<?php

namespace App\Policies;

class ClientPolicy extends PermissionPolicy
{
    protected function prefix(): string
    {
        return 'client';
    }
}
