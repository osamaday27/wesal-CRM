<?php

namespace Tests\Concerns;

use App\Models\Account;
use App\Models\Client;
use App\Models\Contract;
use App\Models\countries;
use App\Models\Employee;
use App\Models\Item;
use App\Models\LeaveBalance;
use App\Models\Offer;
use App\Models\Project;
use App\Models\Shift;
use Illuminate\Support\Str;

trait CreatesCrmData
{
    protected function makeCountry(): countries
    {
        return countries::create(['name' => ['ar' => 'مصر', 'en' => 'Egypt'], 'user_add' => '1']);
    }

    protected function makeClient(array $attrs = []): Client
    {
        return Client::create(array_merge([
            'name'   => 'Client ' . Str::random(5),
            'email'  => Str::random(8) . '@example.com',
            'phone'  => '0100000000',
            'status' => 'new',
        ], $attrs));
    }

    protected function makeProject(Client $client, array $attrs = []): Project
    {
        return Project::create(array_merge([
            'client_id'    => $client->id,
            'name'         => 'Project ' . Str::random(5),
            'project_type' => 'crm',
            'status'       => 'new',
            'priority'     => 'medium',
        ], $attrs));
    }

    protected function makeOffer(Client $client, ?Project $project = null, array $attrs = []): Offer
    {
        return Offer::create(array_merge([
            'client_id'  => $client->id,
            'project_id' => $project?->id,
            'start_date' => '2026-01-01',
            'end_date'   => '2026-02-01',
            'amount'     => 1000,
            'status'     => Offer::STATUS_NEW,
        ], $attrs));
    }

    protected function makeContract(Client $client, array $attrs = []): Contract
    {
        return Contract::create(array_merge([
            'client_id'  => $client->id,
            'type'       => 'software',
            'start_date' => '2026-01-01',
            'end_date'   => '2026-12-31',
            'amount'     => 10000,
            'status'     => 'active',
        ], $attrs));
    }

    protected function makeAccount(float $balance = 0, array $attrs = []): Account
    {
        return Account::create(array_merge([
            'name'            => 'Account ' . Str::random(4),
            'type'            => 'cash',
            'opening_balance' => $balance,
            'current_balance' => $balance,
            'status'          => true,
        ], $attrs));
    }

    protected function makeItem(string $type = 'مصروف'): Item
    {
        return Item::create(['name' => 'Item ' . Str::random(4), 'type' => $type, 'status' => 'active']);
    }

    protected function makeShift(int $allowance = 10): Shift
    {
        return Shift::create([
            'name'            => 'Morning',
            'days'            => ['sunday', 'monday'],
            'start_time'      => '09:00:00',
            'end_time'        => '17:00:00',
            'leave_allowance' => $allowance,
        ]);
    }

    protected function makeEmployee(array $attrs = []): Employee
    {
        return Employee::create(array_merge([
            'full_name'         => 'Employee ' . Str::random(4),
            'employee_code'     => 'E' . Str::random(6),
            'email'             => Str::random(8) . '@wesal.test',
            'job_title'         => 'Dev',
            'employment_status' => 'دائم',
            'employment_type'   => 'دوام كامل',
            'gender'            => 'ذكر',
            'status'            => 'مفعل',
        ], $attrs));
    }

    protected function makeBalance(Employee $employee, int $year, array $attrs = []): LeaveBalance
    {
        return LeaveBalance::create(array_merge([
            'employee_id'    => $employee->id,
            'year'           => $year,
            'total_days'     => 21,
            'used_days'      => 0,
            'remaining_days' => 21,
            'annual_days'    => 15,
            'casual_days'    => 6,
        ], $attrs));
    }
}
