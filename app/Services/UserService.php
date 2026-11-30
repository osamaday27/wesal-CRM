<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * User administration. Privileged attributes are assigned explicitly
 * (never via mass assignment of request input).
 */
class UserService
{
    public function create(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = new User([
                'name'     => $data['name'],
                'email'    => $data['email'],
                'password' => Hash::make($data['password']),
            ]);
            $user->forceFill([
                'roles_name'  => array_values((array) $data['roles_name']),
                'Status'      => $data['Status'] ?? 'Enabled',
                'employee_id' => $data['employee_id'] ?? null,
            ])->save();

            $user->syncRoles((array) $data['roles_name']);

            return $user;
        });
    }

    public function update(User $user, array $data): User
    {
        return DB::transaction(function () use ($user, $data) {
            $user->fill(['name' => $data['name'], 'email' => $data['email']]);

            if (! empty($data['password'])) {
                $user->password = Hash::make($data['password']);
            }

            $user->forceFill([
                'roles_name'  => array_values((array) $data['roles_name']),
                'Status'      => $data['Status'] ?? $user->Status,
                'employee_id' => $data['employee_id'] ?? null,
            ])->save();

            $user->syncRoles((array) $data['roles_name']);

            return $user;
        });
    }

    public function updateProfile(User $user, array $data): User
    {
        $user->update(['name' => $data['name'], 'email' => $data['email']]);

        return $user;
    }

    public function changePassword(User $user, string $current, string $new): void
    {
        if (! Hash::check($current, $user->password)) {
            throw new BusinessRuleException('كلمة المرور الحالية غير صحيحة.', 'current_password');
        }

        $user->forceFill(['password' => Hash::make($new)])->save();
    }

    public function delete(User $user, User $actor): void
    {
        if ($user->is($actor)) {
            throw new BusinessRuleException('لا يمكنك حذف حسابك الحالي.');
        }

        $user->delete();
    }
}
