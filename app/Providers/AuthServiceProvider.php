<?php

namespace App\Providers;

use App\Models;
use App\Policies;
use App\User;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    public const SUPER_ADMIN_ROLE = 'owner';

    protected $policies = [
        Models\Client::class       => Policies\ClientPolicy::class,
        Models\Project::class      => Policies\ProjectPolicy::class,
        Models\Offer::class        => Policies\OfferPolicy::class,
        Models\Contract::class     => Policies\ContractPolicy::class,
        Models\Employee::class     => Policies\EmployeePolicy::class,
        Models\Transaction::class  => Policies\TransactionPolicy::class,
        Models\Account::class      => Policies\AccountPolicy::class,
        Models\Item::class         => Policies\ItemPolicy::class,
        Models\Attendance::class   => Policies\AttendancePolicy::class,
        Models\Leave::class        => Policies\LeavePolicy::class,
        Models\LeaveBalance::class => Policies\LeaveBalancePolicy::class,
        Models\Salary::class       => Policies\SalaryPolicy::class,
        Models\Shift::class        => Policies\ShiftPolicy::class,
        User::class                => Policies\UserPolicy::class,
    ];

    public function boot()
    {
        $this->registerPolicies();

        // The owner role implicitly holds every ability.
        Gate::before(function ($user, string $ability) {
            return $user instanceof User && $user->hasRole(self::SUPER_ADMIN_ROLE) ? true : null;
        });

        // Self-service attendance: anyone linked to an employee record who
        // holds an attendance permission may clock in/out for themselves.
        Gate::define('attendance-self', function (User $user) {
            return $user->employee_id !== null
                && $user->hasAnyPermission(['attendance-check-in', 'attendance-check-out', 'attendance']);
        });
    }
}
