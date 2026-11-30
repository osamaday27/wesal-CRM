<?php

namespace App\Policies;

class ItemPolicy extends PermissionPolicy
{
    protected function prefix(): string
    {
        return 'finance';
    }
}
