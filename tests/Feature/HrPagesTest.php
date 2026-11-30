<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Salary;
use App\Services\LeaveService;
use Tests\TestCase;

class HrPagesTest extends TestCase
{
    public function test_hr_pages_render_for_owner(): void
    {
        $owner    = $this->owner();
        $employee = $this->makeEmployee(['shift_id' => $this->makeShift()->id]);
        $this->makeBalance($employee, now()->year);
        app(LeaveService::class)->save([
            'employee_id' => $employee->id, 'leave_type' => 'annual',
            'start_date' => now()->startOfYear()->addDays(40)->toDateString(), 'end_date' => now()->startOfYear()->addDays(41)->toDateString(),
        ]);
        $salary = Salary::create(['employee_id' => $employee->id, 'month' => '2026-01', 'basic_salary' => 1, 'net_salary' => 1, 'status' => 'pending']);
        $attendance = Attendance::create(['employee_id' => $employee->id, 'attendance_date' => '2026-01-01', 'check_in' => '2026-01-01 09:00:00']);

        foreach ([
            route('employees.leaves'), route('leaves.create'), route('salaries.edit', $salary),
            route('attendance.attendanceedit', $attendance), route('leave-balances.manage'),
            route('shifts.manage'), route('notifications.index'),
        ] as $url) {
            $this->actingAs($owner)->get($url)->assertOk();
        }
    }

    public function test_employee_without_hr_permissions_sees_only_own_leaves(): void
    {
        $me    = $this->makeEmployee(['full_name' => 'Self Person']);
        $other = $this->makeEmployee(['full_name' => 'Other Person']);
        foreach ([$me, $other] as $e) {
            $this->makeBalance($e, 2026);
            app(LeaveService::class)->save(['employee_id' => $e->id, 'leave_type' => 'sick', 'start_date' => '2026-02-01', 'end_date' => '2026-02-01']);
        }

        $this->actingAs($this->userWith([], ['employee_id' => $me->id]))
            ->get(route('employees.leaves'))
            ->assertOk()
            ->assertSee('Self Person')
            ->assertDontSee('Other Person');
    }

    public function test_user_without_employee_link_cannot_open_attendance_check(): void
    {
        $this->actingAs($this->userWith(['attendance-check-in']))->get(route('attendance.check'))->assertForbidden();
    }
}
