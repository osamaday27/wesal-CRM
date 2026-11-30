<?php

namespace Tests\Feature;

use App\Http\Livewire\Attendance\Check;
use App\Http\Livewire\Employees\Index as EmployeesIndex;
use App\Http\Livewire\Employees\Leaves\Create as LeaveCreate;
use App\Http\Livewire\Employees\Leaves\Index as LeavesIndex;
use App\Http\Livewire\Employees\Salaries\Index as SalariesIndex;
use App\Http\Livewire\LeaveBalances\Manage as BalancesManage;
use App\Http\Livewire\Shifts\Manage as ShiftsManage;
use App\Models\Attendance;
use App\Models\Leave;
use App\Models\LeaveBalance;
use App\Models\Salary;
use App\Services\LeaveService;
use Carbon\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class HrFlowTest extends TestCase
{
    public function test_employee_requests_own_leave_and_balance_is_deducted(): void
    {
        $shift    = $this->makeShift(10);
        $employee = $this->makeEmployee(['shift_id' => $shift->id]);
        $this->makeBalance($employee, 2026);
        $this->actingAs($this->userWith([], ['employee_id' => $employee->id]));

        Livewire::test(LeaveCreate::class)
            ->set('leave_type', 'annual')
            ->set('leave_start_date', '2026-03-01')
            ->set('leave_end_date', '2026-03-03')
            ->call('saveLeave')
            ->assertHasNoErrors();

        $leave = Leave::firstOrFail();
        $this->assertSame($employee->id, $leave->employee_id);
        $this->assertSame(3, $leave->days_count);

        $balance = LeaveBalance::first();
        $this->assertSame(12, $balance->annual_days);
        $this->assertSame(3, $balance->used_days);
        $this->assertSame(18, $balance->remaining_days);
    }

    public function test_regular_employee_cannot_file_leave_for_someone_else(): void
    {
        $shift = $this->makeShift(10);
        $me    = $this->makeEmployee(['shift_id' => $shift->id]);
        $other = $this->makeEmployee(['shift_id' => $shift->id]);
        $this->makeBalance($me, 2026);
        $this->makeBalance($other, 2026);
        $this->actingAs($this->userWith([], ['employee_id' => $me->id]));

        Livewire::test(LeaveCreate::class)
            ->set('leave_employee_id', $other->id)
            ->set('leave_type', 'annual')
            ->set('leave_start_date', '2026-03-01')
            ->set('leave_end_date', '2026-03-01')
            ->call('saveLeave');

        $this->assertSame(0, Leave::where('employee_id', $other->id)->count());
        $this->assertSame(1, Leave::where('employee_id', $me->id)->count());
    }

    public function test_overlapping_and_over_allowance_leaves_are_rejected(): void
    {
        $employee = $this->makeEmployee(['shift_id' => $this->makeShift(4)->id]);
        $this->makeBalance($employee, 2026);
        $service = app(LeaveService::class);

        $service->save(['employee_id' => $employee->id, 'leave_type' => 'annual', 'start_date' => '2026-04-01', 'end_date' => '2026-04-02']);

        $this->expectException(\App\Exceptions\BusinessRuleException::class);
        $service->save(['employee_id' => $employee->id, 'leave_type' => 'casual', 'start_date' => '2026-04-02', 'end_date' => '2026-04-02']);
    }

    public function test_leave_longer_than_shift_allowance_is_rejected(): void
    {
        $employee = $this->makeEmployee(['shift_id' => $this->makeShift(4)->id]);
        $this->makeBalance($employee, 2026);

        $this->expectExceptionMessage('4');
        app(LeaveService::class)->save(['employee_id' => $employee->id, 'leave_type' => 'annual', 'start_date' => '2026-05-01', 'end_date' => '2026-05-10']);
    }

    public function test_rejecting_leave_restores_balance_and_needs_permission(): void
    {
        $employee = $this->makeEmployee(['shift_id' => $this->makeShift(10)->id]);
        $this->makeBalance($employee, 2026);
        $leave = app(LeaveService::class)->save([
            'employee_id' => $employee->id, 'leave_type' => 'casual', 'start_date' => '2026-06-01', 'end_date' => '2026-06-02',
        ]);
        $this->assertSame(4, LeaveBalance::first()->casual_days);

        $this->actingAs($this->userWith([], ['employee_id' => $employee->id]));
        Livewire::test(LeavesIndex::class)->call('reject', $leave->id)->assertForbidden();

        $this->actingAs($this->userWith(['leaves-list', 'leaves-edit']));
        Livewire::test(LeavesIndex::class)->call('reject', $leave->id);

        $this->assertSame('rejected', $leave->fresh()->status);
        $balance = LeaveBalance::first();
        $this->assertSame(6, $balance->casual_days);
        $this->assertSame(21, $balance->remaining_days);
        $this->assertSame(0, $balance->used_days);
    }

    public function test_sick_leave_does_not_consume_paid_balance(): void
    {
        $employee = $this->makeEmployee();
        $this->makeBalance($employee, 2026);

        app(LeaveService::class)->save([
            'employee_id' => $employee->id, 'leave_type' => 'sick', 'start_date' => '2026-07-01', 'end_date' => '2026-07-07',
        ]);

        $this->assertSame(21, LeaveBalance::first()->remaining_days);
    }

    public function test_hr_records_leave_and_manages_balances(): void
    {
        $shift    = $this->makeShift(10);
        $employee = $this->makeEmployee(['shift_id' => $shift->id]);
        $this->actingAs($this->userWith(['leaves-list', 'leaves-create', 'leaves-edit']));

        Livewire::test(BalancesManage::class)
            ->set('employee_id', $employee->id)
            ->set('year', 2026)
            ->set('total_days', 21)->set('used_days', 0)->set('annual_days', 15)->set('casual_days', 6)
            ->set('shift_id', $shift->id)
            ->call('save')
            ->assertHasNoErrors();

        // HR records an already-approved leave for the employee through the unified apply form.
        Livewire::test(LeaveCreate::class)
            ->set('leave_employee_id', $employee->id)
            ->set('leave_shift_id', $shift->id)
            ->call('setType', 'annual')
            ->set('leave_start_date', '2026-08-01')
            ->set('leave_end_date', '2026-08-02')
            ->set('leave_status', 'approved')
            ->assertViewHas('days', 2)
            ->call('saveLeave')
            ->assertHasNoErrors();

        $this->assertSame(13, LeaveBalance::firstWhere('employee_id', $employee->id)->annual_days);
        $this->assertDatabaseHas('leaves', ['employee_id' => $employee->id, 'status' => 'approved']);
    }

    public function test_regular_employee_cannot_self_approve(): void
    {
        $employee = $this->makeEmployee(['shift_id' => $this->makeShift(10)->id]);
        $this->makeBalance($employee, 2026);
        $this->actingAs($this->userWith([], ['employee_id' => $employee->id]));

        Livewire::test(LeaveCreate::class)
            ->set('leave_start_date', '2026-09-01')
            ->set('leave_end_date', '2026-09-01')
            ->set('leave_status', 'approved') // tampered
            ->call('saveLeave')
            ->assertHasNoErrors();

        $this->assertSame('pending', Leave::firstOrFail()->status);
    }

    public function test_employee_can_cancel_own_pending_leave_but_not_others(): void
    {
        $shift = $this->makeShift(10);
        $me    = $this->makeEmployee(['shift_id' => $shift->id]);
        $other = $this->makeEmployee(['shift_id' => $shift->id]);
        $this->makeBalance($me, 2026);
        $this->makeBalance($other, 2026);
        $service = app(LeaveService::class);
        $mine    = $service->save(['employee_id' => $me->id, 'leave_type' => 'annual', 'start_date' => '2026-10-01', 'end_date' => '2026-10-02']);
        $theirs  = $service->save(['employee_id' => $other->id, 'leave_type' => 'annual', 'start_date' => '2026-10-01', 'end_date' => '2026-10-02']);

        $this->actingAs($this->userWith([], ['employee_id' => $me->id]));

        Livewire::test(LeavesIndex::class)->call('cancel', $theirs->id)->assertForbidden();
        Livewire::test(LeavesIndex::class)->call('cancel', $mine->id);

        $this->assertSame('cancelled', $mine->fresh()->status);
        $this->assertSame('pending', $theirs->fresh()->status);
        $this->assertSame(15, LeaveBalance::firstWhere('employee_id', $me->id)->annual_days, 'balance restored');
    }

    public function test_leaves_module_tabs_render_as_one_page(): void
    {
        $owner = $this->owner();

        foreach (['employees.leaves' => 'tab_requests', 'leaves.create' => 'tab_apply', 'leave-balances.manage' => 'tab_balances'] as $route => $tab) {
            $this->actingAs($owner)->get(route($route))
                ->assertOk()
                ->assertSee(__('leaves_trans.tab_requests'))
                ->assertSee(__('leaves_trans.tab_apply'))
                ->assertSee(__('leaves_trans.tab_balances'))
                ->assertSee('aria-current="page"', false);
        }
    }

    public function test_staff_only_see_tabs_they_are_allowed_to(): void
    {
        $employee = $this->makeEmployee();

        $this->actingAs($this->userWith([], ['employee_id' => $employee->id]))
            ->get(route('employees.leaves'))
            ->assertOk()
            ->assertSee(__('leaves_trans.tab_apply'))
            ->assertDontSee(__('leaves_trans.tab_balances'));

        $this->actingAs($this->userWith([], ['employee_id' => $employee->id]))
            ->get(route('leave-balances.manage'))
            ->assertForbidden();
    }

    public function test_requests_list_filters_by_status(): void
    {
        $shift = $this->makeShift(10);
        $a = $this->makeEmployee(['full_name' => 'Approved Person', 'shift_id' => $shift->id]);
        $b = $this->makeEmployee(['full_name' => 'Pending Person', 'shift_id' => $shift->id]);
        $this->makeBalance($a, 2026);
        $this->makeBalance($b, 2026);
        $service = app(LeaveService::class);
        $service->save(['employee_id' => $a->id, 'leave_type' => 'sick', 'start_date' => '2026-03-01', 'end_date' => '2026-03-01', 'status' => 'approved']);
        $service->save(['employee_id' => $b->id, 'leave_type' => 'sick', 'start_date' => '2026-03-01', 'end_date' => '2026-03-01']);

        $this->actingAs($this->userWith(['leaves-list']));

        Livewire::test(LeavesIndex::class)
            ->set('filterStatus', 'pending')
            ->assertSee('Pending Person')
            ->assertDontSee('Approved Person');
    }

    public function test_attendance_check_in_and_out(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-01-10 09:00:00', config('app.timezone')));
        $employee = $this->makeEmployee();
        $this->actingAs($this->userWith(['attendance-check-in'], ['employee_id' => $employee->id]));

        $component = Livewire::test(Check::class)->call('checkIn');
        $component->call('checkIn'); // second check-in is refused

        Carbon::setTestNow(Carbon::parse('2026-01-10 17:30:00', config('app.timezone')));
        $component->call('checkOut');

        $row = Attendance::firstOrFail();
        $this->assertSame(1, Attendance::count());
        $this->assertSame(510, $row->hours); // minutes
        Carbon::setTestNow();
    }

    public function test_attendance_requires_permission(): void
    {
        $employee = $this->makeEmployee();
        $this->actingAs($this->userWith([], ['employee_id' => $employee->id]));

        Livewire::test(Check::class)->call('checkIn')->assertForbidden();
        $this->assertSame(0, Attendance::count());
    }

    public function test_salary_net_is_computed_server_side_and_duplicates_blocked(): void
    {
        $employee = $this->makeEmployee();
        $this->actingAs($this->userWith(['employee-salary']));

        Livewire::test(SalariesIndex::class)
            ->set('employee_id', $employee->id)
            ->set('month', '2026-01')
            ->set('basic_salary', 5000)->set('allowances', 500)->set('deductions', 250)
            ->set('net_salary', 999999) // client-side tampering is ignored
            ->set('status', 'pending')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertEquals(5250, (float) Salary::firstOrFail()->net_salary);

        Livewire::test(SalariesIndex::class)
            ->set('employee_id', $employee->id)->set('month', '2026-01')
            ->set('basic_salary', 1)->set('status', 'pending')
            ->call('save')
            ->assertHasErrors(['month']);
    }

    public function test_shift_assignment_moves_employees(): void
    {
        $e1 = $this->makeEmployee();
        $e2 = $this->makeEmployee();
        $this->actingAs($this->userWith(['employee-shift']));

        Livewire::test(ShiftsManage::class)
            ->set('name', 'Night')->set('days', ['friday', 'sunday', 'sunday'])
            ->set('start_time', '20:00')->set('end_time', '23:00')->set('leave_allowance', 5)
            ->set('employee_ids', [$e1->id, $e2->id])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertNotNull($e1->fresh()->shift_id);
        $this->assertSame(['sunday', 'friday'], \App\Models\Shift::first()->days);
    }

    public function test_employee_soft_delete_keeps_user_account(): void
    {
        $employee = $this->makeEmployee();
        $linked   = $this->userWith([], ['employee_id' => $employee->id]);
        $this->actingAs($this->userWith(['employee-list', 'employee-delete']));

        Livewire::test(EmployeesIndex::class)->set('deleteId', $employee->id)->call('delete');

        $this->assertSoftDeleted($employee);
        $this->assertModelExists($linked);
        $this->assertNull($linked->fresh()->employee_id);
    }
}
