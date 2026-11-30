<?php

namespace App\Policies;

use App\User;
use Illuminate\Auth\Access\HandlesAuthorization;

/**
 * Maps the standard resource abilities onto the Spatie permission names
 * used by this CRM: "{prefix}-list|create|edit|delete|show".
 */
abstract class PermissionPolicy
{
    use HandlesAuthorization;

    abstract protected function prefix(): string;

    public function viewAny(User $user): bool
    {
        return $this->allows($user, 'list');
    }

    public function view(User $user, $model = null): bool
    {
        return $this->allows($user, 'show') || $this->allows($user, 'list');
    }

    public function create(User $user): bool
    {
        return $this->allows($user, 'create');
    }

    public function update(User $user, $model = null): bool
    {
        return $this->allows($user, 'edit');
    }

    public function delete(User $user, $model = null): bool
    {
        return $this->allows($user, 'delete');
    }

    protected function allows(User $user, string $action): bool
    {
        return $this->has($user, $this->prefix() . '-' . $action);
    }

    protected function has(User $user, string ...$permissions): bool
    {
        foreach ($permissions as $permission) {
            try {
                if ($user->hasPermissionTo($permission)) {
                    return true;
                }
            } catch (\Spatie\Permission\Exceptions\PermissionDoesNotExist) {
                // Unknown permission name => not granted.
            }
        }

        return false;
    }
}
