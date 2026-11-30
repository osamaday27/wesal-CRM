<?php

namespace Tests\Feature;

use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_guest_is_redirected_to_login_from_crm_pages(): void
    {
        foreach (['clients.index', 'projects.index', 'offers.index', 'contracts.index', 'finance.transactions.index', 'employees.index', 'users.index'] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
    }

    public function test_login_page_is_branded_wesal_and_arabic_by_default(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('logo-wesal.png', false)
            ->assertSee('auth.css', false)
            ->assertSee('مرحبًا بعودتك')
            ->assertSee('تسجيل الدخول')
            ->assertDontSee('SHENDY');
    }

    public function test_login_page_language_can_be_switched(): void
    {
        $this->get(route('login', ['lang' => 'en']))
            ->assertOk()
            ->assertSee('dir="ltr"', false)
            ->assertSee('Welcome back');

        // Choice is remembered for the next request.
        $this->get(route('login'))->assertSee('Welcome back');
    }

    public function test_failed_login_shows_translated_error_and_keeps_email(): void
    {
        $this->from(route('login'))->post(route('login'), ['email' => 'nobody@wesal.test', 'password' => 'wrong'])
            ->assertRedirect(route('login'));

        $this->get(route('login'))
            ->assertSee(__('auth.failed', [], 'ar'))
            ->assertSee('value="nobody@wesal.test"', false);
    }

    public function test_guest_root_redirects_to_login_and_reset_pages_render(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('password.request'))->assertOk()->assertSee('استعادة كلمة المرور');
        $this->get(route('password.reset', ['token' => 'abc', 'email' => 'a@b.c']))->assertOk()->assertSee('name="token" value="abc"', false);
    }

    public function test_public_registration_is_disabled(): void
    {
        $this->get('/register')->assertNotFound();
    }

    public function test_user_can_log_in_and_out(): void
    {
        $user = $this->userWith();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password'])->assertRedirect();
        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect();
        $this->assertGuest();
    }

    public function test_disabled_user_cannot_log_in(): void
    {
        $user = $this->userWith();
        $user->forceFill(['Status' => 'not_Enabled'])->save();

        $this->post(route('login'), ['email' => $user->email, 'password' => 'password']);
        $this->assertGuest();
    }

    public function test_legacy_catch_all_view_route_is_gone(): void
    {
        $this->actingAs($this->owner())->get('/ar/layouts.master')->assertNotFound();
    }
}
