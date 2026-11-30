<?php

namespace App\Policies;

class AttendancePolicy extends PermissionPolicy
{
    protected function prefix(): string
    {
        return 'attendance';
    }
}
