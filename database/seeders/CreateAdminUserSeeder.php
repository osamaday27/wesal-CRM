<?php

namespace Database\Seeders;

use App\Providers\AuthServiceProvider;
use App\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

/**
 * Creates the Wesal CRM owner account. Credentials come from the environment
 * (WESAL_ADMIN_EMAIL / WESAL_ADMIN_PASSWORD); a random password is generated
 * and printed when none is configured, so no default password ships in code.
 */
class CreateAdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email    = env('WESAL_ADMIN_EMAIL', 'admin@wesal.local');
        $password = env('WESAL_ADMIN_PASSWORD') ?: Str::random(16);

        $role = Role::firstOrCreate(['name' => AuthServiceProvider::SUPER_ADMIN_ROLE, 'guard_name' => 'web']);
        $role->syncPermissions(Permission::where('guard_name', 'web')->get());

        $user = User::where('email', $email)->first();
        if (! $user) {
            $user = new User(['name' => 'Wesal Admin', 'email' => $email, 'password' => Hash::make($password)]);
            $user->forceFill([
                'roles_name'        => [AuthServiceProvider::SUPER_ADMIN_ROLE],
                'Status'            => 'Enabled',
                'email_verified_at' => now(),
            ])->save();

            if (! env('WESAL_ADMIN_PASSWORD')) {
                $this->command?->warn("Wesal admin created: {$email} / {$password} (change it after first login)");
            }
        }

        $user->assignRole($role);
    }
}
