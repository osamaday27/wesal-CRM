<?php

namespace App\Policies;

use App\Models\Leave;
use App\User;

/**
 * HR staff (leaves-*) manage all leaves. Any employee may request leave
 * for themselves and edit/cancel their own pending requests only.
 */
class LeavePolicy extends PermissionPolicy
{
    protected function prefix(): string
    {
        return 'leaves';
    }

    public function view(User $user, $leave = null): bool
    {
        return parent::view($user) || ($leave instanceof Leave && $this->owns($user, $leave));
    }

    public function create(User $user): bool
    {
        return parent::create($user) || $user->employee_id !== null;
    }

    /** Request leave on behalf of another employee. */
    public function createForOthers(User $user): bool
    {
        return $this->allows($user, 'create') || $this->allows($user, 'edit');
    }

    public function update(User $user, $leave = null): bool
    {
        if (parent::update($user)) {
            return true;
        }

        return $leave instanceof Leave && $this->owns($user, $leave) && $leave->status === 'pending';
    }

    public function approve(User $user, Leave $leave): bool
    {
        return $this->allows($user, 'edit');
    }

    private function owns(User $user, Leave $leave): bool
    {
        return $user->employee_id !== null && (int) $leave->employee_id === (int) $user->employee_id;
    }
}
