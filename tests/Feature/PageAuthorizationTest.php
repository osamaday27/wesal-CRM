<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Every CRM page must be forbidden without its permission and render
 * successfully (layout + Livewire component) with it.
 */
class PageAuthorizationTest extends TestCase
{
    public static function pages(): array
    {
        return [
            'clients index'      => ['clients.index', 'client-list'],
            'clients create'     => ['clients.create', 'client-create'],
            'projects index'     => ['projects.index', 'project-list'],
            'projects create'    => ['projects.create', 'project-create'],
            'offers index'       => ['offers.index', 'offer-list'],
            'offers create'      => ['offers.create', 'offer-create'],
            'contracts index'    => ['contracts.index', 'contract-list'],
            'contracts create'   => ['contracts.create', 'contract-create'],
            'transactions index' => ['finance.transactions.index', 'finance-list'],
            'expense create'     => ['finance.transactions.create.expense', 'finance-create'],
            'income create'      => ['finance.transactions.create.income', 'finance-create'],
            'accounts manage'    => ['finance.accounts.manage', 'finance-list'],
            'items manage'       => ['finance.items.index', 'finance-list'],
            'employees index'    => ['employees.index', 'employee-list'],
            'employees create'   => ['employees.create', 'employee-create'],
            'salaries'           => ['employees.salaries', 'employee-salary'],
            'shifts'             => ['shifts.manage', 'employee-shift'],
            'leave balances'     => ['leave-balances.manage', 'leaves-list'],
            'attendance manage'  => ['attendance.manage', 'attendance-list'],
            'users index'        => ['users.index', 'users-list'],
            'roles index'        => ['roles.index', 'role-list'],
        ];
    }

    /** @dataProvider pages */
    public function test_page_is_forbidden_without_permission(string $route, string $permission): void
    {
        $this->actingAs($this->userWith(['some-other-permission']))
            ->get(route($route))
            ->assertForbidden();
    }

    /** @dataProvider pages */
    public function test_page_renders_with_permission(string $route, string $permission): void
    {
        $this->actingAs($this->userWith([$permission]))
            ->get(route($route))
            ->assertOk();
    }

    public function test_owner_can_open_every_page(): void
    {
        $owner = $this->owner();

        foreach (self::pages() as [$route]) {
            $this->actingAs($owner)->get(route($route))->assertOk();
        }
    }

    public function test_detail_pages_render_for_existing_records(): void
    {
        $owner    = $this->owner();
        $client   = $this->makeClient();
        $project  = $this->makeProject($client);
        $offer    = $this->makeOffer($client, $project);
        $contract = $this->makeContract($client, ['project_id' => $project->id, 'offer_id' => $offer->id]);
        $employee = $this->makeEmployee();

        $routes = [
            route('clients.show', $client), route('clients.edit', $client),
            route('projects.show', $project), route('projects.edit', $project),
            route('offers.show', $offer), route('offers.edit', $offer),
            route('offers.followup', $offer), route('offers.status', $offer),
            route('contracts.show', $contract), route('contracts.edit', $contract),
            route('employees.show', $employee), route('employees.edit', $employee),
        ];

        foreach ($routes as $url) {
            $this->actingAs($owner)->get($url)->assertOk();
        }
    }

    public function test_settings_module_requires_settings_permission(): void
    {
        $this->makeCountry();

        foreach (['countries.index', 'government.index', 'city.index', 'area.index'] as $route) {
            $this->actingAs($this->userWith(['client-list']))->get(route($route))->assertForbidden();
            $this->actingAs($this->userWith(['settings']))->get(route($route))->assertOk();
        }
    }

    public function test_missing_records_return_404_not_500(): void
    {
        $owner = $this->owner();

        foreach (['clients.show', 'projects.edit', 'offers.show', 'contracts.edit', 'employees.show'] as $route) {
            $this->actingAs($owner)->get(route($route, 999999))->assertNotFound();
        }
    }
}
