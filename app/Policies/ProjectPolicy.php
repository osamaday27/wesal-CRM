<?php

namespace App\Policies;

class ProjectPolicy extends PermissionPolicy
{
    protected function prefix(): string
    {
        return 'project';
    }
}
