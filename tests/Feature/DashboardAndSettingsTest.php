<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Services\DashboardService;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\PermissionTableSeeder;
use Tests\TestCase;

class DashboardAndSettingsTest extends TestCase
{
    public function test_dashboard_renders_kpis_for_owner_with_demo_data(): void
    {
        $this->seed(PermissionTableSeeder::class);
        $owner = $this->owner();
        $this->seed(DemoDataSeeder::class);

        $this->actingAs($owner)->get(route('dashbord.index'))
            ->assertOk()
            ->assertSee(__('dashbord_trans.cash_balance'))
            ->assertSee('id="chart-cashflow"', false)
            ->assertSee('شركة السلام للنقل');
    }

    public function test_dashboard_kpis_are_correct(): void
    {
        $this->seed(PermissionTableSeeder::class);
        $this->owner();
        $this->seed(DemoDataSeeder::class);

        $d = app(DashboardService::class)->data();

        $this->assertSame(10, $d['clients']['total']);
        $this->assertSame(10, $d['contracts']['total']);
        $this->assertSame(10, $d['hr']['employees']);
        $this->assertSame(8, $d['hr']['present_today']);
        $this->assertSame(80.0, $d['hr']['attendance_rate']);
        $this->assertSame(3, $d['offers']['won']);
        $this->assertSame(60.0, $d['offers']['win_rate']); // 3 signed vs 2 lost
        $this->assertCount(12, $d['charts']['cashflow']['labels']);
        $this->assertGreaterThan(0, array_sum($d['charts']['cashflow']['income']));
        $this->assertGreaterThan(0, $d['contracts']['outstanding']);
    }

    public function test_dashboard_is_cached_and_refresh_flushes_it(): void
    {
        $owner = $this->owner();
        $this->actingAs($owner)->get(route('dashbord.index'))->assertOk();

        $this->makeClient();
        $this->assertSame(0, app(DashboardService::class)->data()['clients']['total'], 'served from cache');

        $this->actingAs($owner)->get(route('dashbord.index', ['refresh' => 1]))->assertOk();
        $this->assertSame(1, app(DashboardService::class)->data()['clients']['total']);
    }

    public function test_user_without_dashboard_permission_is_sent_to_first_allowed_module(): void
    {
        $this->actingAs($this->userWith(['clients', 'client-list']))
            ->get(route('dashbord.index'))
            ->assertRedirect(route('clients.index'));
    }

    public function test_dashboard_only_shows_sections_the_user_may_see(): void
    {
        $this->makeClient(['name' => 'Visible Client Co']);

        $this->actingAs($this->userWith(['Dashboard', 'clients']))
            ->get(route('dashbord.index'))
            ->assertOk()
            ->assertSee(__('dashbord_trans.clients'))
            ->assertDontSee(__('dashbord_trans.cash_balance'))
            ->assertDontSee('id="chart-cashflow"', false);
    }

    public function test_every_module_page_renders_with_demo_data_without_n_plus_one(): void
    {
        $this->seed(DemoDataSeeder::class);
        $owner = $this->owner();
        $first = fn ($model) => $model::query()->firstOrFail();

        $urls = [
            route('clients.index'), route('projects.index'), route('offers.index'), route('contracts.index'),
            route('finance.transactions.index'), route('finance.accounts.manage'), route('finance.items.index'),
            route('employees.index'), route('employees.salaries'), route('shifts.manage'), route('employees.leaves'),
            route('leave-balances.manage'), route('attendance.manage'), route('users.index'), route('roles.index'),
            route('clients.show', $first(\App\Models\Client::class)), route('projects.show', $first(\App\Models\Project::class)),
            route('offers.show', $first(\App\Models\Offer::class)), route('offers.followup', $first(\App\Models\Offer::class)),
            route('contracts.show', $first(\App\Models\Contract::class)), route('employees.show', $first(\App\Models\Employee::class)),
            route('finance.transactions.show', $first(\App\Models\Transaction::class)), route('users.show', $first(\App\User::class)),
        ];

        foreach ($urls as $url) {
            $this->actingAs($owner)->get($url)->assertOk();
        }
    }

    public function test_demo_seeder_is_idempotent(): void
    {
        $this->seed(DemoDataSeeder::class);
        $this->seed(DemoDataSeeder::class);

        $this->assertSame(10, Client::count());
    }

    public function test_settings_hub_lists_sections_with_counts(): void
    {
        $this->seed(DemoDataSeeder::class);

        $this->actingAs($this->owner())->get(route('settings.index'))
            ->assertOk()
            ->assertSee(__('settings_trans.countries'))
            ->assertSee(__('settings_trans.currencies'))
            ->assertSee(__('settings_trans.shifts'))
            ->assertSee('10 ' . __('settings_trans.records'));
    }

    public function test_every_settings_section_opens(): void
    {
        $this->seed(DemoDataSeeder::class);
        $owner = $this->owner();

        foreach (['countries.index', 'government.index', 'city.index', 'area.index', 'currencies.index',
                  'nationalities_settings.index', 'finance.settings', 'finance.accounts.manage', 'finance.items.index'] as $route) {
            $this->actingAs($owner)->get(route($route))->assertOk();
        }
    }

    public function test_dependent_location_dropdowns_return_translated_names(): void
    {
        $this->seed(DemoDataSeeder::class);
        $egypt = \App\Models\countries::first();
        $cairo = \App\Models\government::first();

        $this->actingAs($this->userWith(['settings']))->getJson(url('ar/city/' . $egypt->id))
            ->assertOk()->assertJsonFragment(['القاهرة']);
        $this->actingAs($this->userWith(['settings']))->getJson(url('ar/area/' . $cairo->id))
            ->assertOk()->assertJsonFragment(['مدينة نصر']);
    }

    public function test_layout_is_branded_and_free_of_theme_demo_text(): void
    {
        $this->actingAs($this->owner())->get(route('dashbord.index'))
            ->assertOk()
            ->assertSee('وصال CRM')
            ->assertDontSee('بيبسيكو')
            ->assertDontSee('View All Apps')
            ->assertDontSee('Powered by RIS')
            ->assertSee('wesal.css', false);
    }

    public function test_all_used_translation_keys_exist_in_both_languages(): void
    {
        $used = [];
        foreach (['resources/views', 'app'] as $dir) {
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(base_path($dir)));
            foreach ($it as $f) {
                if (! str_ends_with($f->getFilename(), '.php')) {
                    continue;
                }
                preg_match_all("/(?:trans|__|@lang)\(\s*'([A-Za-z0-9_]+_trans)\.([A-Za-z0-9_]+)'/", file_get_contents($f->getPathname()), $m, PREG_SET_ORDER);
                foreach ($m as $x) {
                    $used[$x[1] . '.' . $x[2]] = true;
                }
            }
        }

        $missing = [];
        foreach (['ar', 'en'] as $locale) {
            foreach (array_keys($used) as $key) {
                if (! \Illuminate\Support\Facades\Lang::has($key, $locale, false)) {
                    $missing[] = "$locale:$key";
                }
            }
        }

        $this->assertSame([], $missing);
    }
}
