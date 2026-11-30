<?php

namespace Tests\Feature;

use App\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    public function test_admin_creates_user_without_mass_assignment_leaks(): void
    {
        Role::findOrCreate('sales', 'web');
        $employee = $this->makeEmployee();
        $admin = $this->userWith(['users-list', 'users-create']);

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'New Hire', 'email' => 'hire@wesal.test',
            'password' => 'secret-123', 'confirm-password' => 'secret-123',
            'roles_name' => ['sales'], 'Status' => 'Enabled', 'employee_id' => $employee->id,
            'remember_token' => 'injected', 'email_verified_at' => '2000-01-01',
        ])->assertRedirect(route('users.index'));

        $user = User::firstWhere('email', 'hire@wesal.test');
        $this->assertTrue($user->hasRole('sales'));
        $this->assertSame($employee->id, (int) $user->employee_id);
        $this->assertNotSame('injected', $user->remember_token);
        $this->assertTrue(Hash::check('secret-123', $user->password));
    }

    public function test_user_store_requires_permission_and_valid_role(): void
    {
        $this->actingAs($this->userWith(['users-list']))
            ->post(route('users.store'), ['name' => 'x', 'email' => 'x@x.test', 'password' => 'secret-123', 'confirm-password' => 'secret-123', 'roles_name' => ['ghost']])
            ->assertForbidden();

        $this->actingAs($this->userWith(['users-create']))
            ->post(route('users.store'), ['name' => 'x', 'email' => 'x@x.test', 'password' => 'secret-123', 'confirm-password' => 'secret-123', 'roles_name' => ['ghost']])
            ->assertSessionHasErrors('roles_name.0');
    }

    public function test_update_keeps_password_when_blank_and_syncs_roles(): void
    {
        Role::findOrCreate('a', 'web');
        Role::findOrCreate('b', 'web');
        $target = $this->userWith();
        $target->assignRole('a');
        $oldHash = $target->password;

        $this->actingAs($this->userWith(['users-edit']))->put(route('users.update', $target), [
            'name' => 'Renamed', 'email' => $target->email, 'password' => '', 'confirm-password' => '', 'roles' => ['b'],
        ])->assertRedirect(route('users.index'));

        $target->refresh();
        $this->assertSame('Renamed', $target->name);
        $this->assertSame($oldHash, $target->password);
        $this->assertSame(['b'], $target->getRoleNames()->all());
    }

    public function test_user_cannot_delete_themselves_and_delete_targets_route_user(): void
    {
        $admin  = $this->userWith(['users-delete']);
        $victim = $this->userWith();
        $bystander = $this->userWith();

        $this->actingAs($admin)->delete(route('users.destroy', $admin), ['id' => $bystander->id]);
        $this->assertModelExists($admin);
        $this->assertModelExists($bystander);

        $this->actingAs($admin)->delete(route('users.destroy', $victim))->assertRedirect(route('users.index'));
        $this->assertModelMissing($victim);
    }

    public function test_profile_and_password_change(): void
    {
        $user = $this->userWith();

        $this->actingAs($user)->post(route('profile.update'), ['name' => 'Me', 'email' => 'me@wesal.test'])->assertRedirect();
        $this->assertSame('me@wesal.test', $user->fresh()->email);

        $this->actingAs($user)->post(route('profile.change-password'), [
            'current_password' => 'wrong', 'password' => 'new-pass-123', 'password_confirmation' => 'new-pass-123',
        ])->assertSessionHasErrors('current_password');

        $this->actingAs($user)->post(route('profile.change-password'), [
            'current_password' => 'password', 'password' => 'new-pass-123', 'password_confirmation' => 'new-pass-123',
        ])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('new-pass-123', $user->fresh()->password));
    }

    public function test_csrf_protection_is_enabled_for_state_changing_routes(): void
    {
        $this->assertContains(
            \App\Http\Middleware\VerifyCsrfToken::class,
            app(\Illuminate\Contracts\Http\Kernel::class)->getMiddlewareGroups()['web']
        );
        $this->assertSame([], (new \ReflectionProperty(\App\Http\Middleware\VerifyCsrfToken::class, 'except'))->getDefaultValue());
    }

    public function test_owner_role_cannot_be_deleted(): void
    {
        $owner = $this->owner();
        $role  = Role::findByName('owner', 'web');

        $this->actingAs($owner)->delete(route('roles.destroy', $role))->assertRedirect(route('roles.index'));
        $this->assertModelExists($role);
    }

    public function test_clients_export_is_queued_and_downloadable_only_by_requester(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $user = $this->userWith(['client-list']);
        $this->makeClient(['name' => 'Exported Co']);

        $this->actingAs($user)->post(route('clients.export'))->assertRedirect();

        $notification = $user->fresh()->notifications()->firstOrFail();
        $url = $notification->data['url'];

        $this->actingAs($user)->get($url)->assertOk();
        $this->actingAs($this->userWith(['client-list']))->get($url)->assertForbidden();
        $this->actingAs($user)->get(route('notifications.index'))->assertOk()->assertSee('تصدير العملاء');
    }
}
