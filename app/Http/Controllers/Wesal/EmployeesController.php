<?php

namespace App\Http\Controllers\Wesal;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\LeaveBalance;
use App\Models\Salary;
use App\Models\Shift;
use Illuminate\Http\Request;

class EmployeesController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Employee::class);

        return view('employees.index');
    }

    public function create()
    {
        $this->authorize('create', Employee::class);

        return view('employees.create');
    }

    public function show(Employee $employee)
    {
        $this->authorize('view', $employee);

        return view('employees.show', ['id' => $employee->id]);
    }

    public function edit(Employee $employee)
    {
        $this->authorize('update', $employee);

        return view('employees.edit', ['id' => $employee->id]);
    }

    public function salaries()
    {
        $this->authorize('viewAny', Salary::class);

        return view('employees.salaries.index');
    }

    public function editSalary(Salary $salary)
    {
        $this->authorize('update', $salary);

        return view('employees.salaries.edit', ['id' => $salary->id]);
    }

    public function leaves(Request $request)
    {
        abort_unless($request->user()->can('viewAny', Leave::class) || $request->user()->employee_id, 403);

        return view('employees.leaves.hub', ['tab' => 'requests']);
    }

    public function createLeave()
    {
        $this->authorize('create', Leave::class);

        return view('employees.leaves.hub', ['tab' => 'apply']);
    }

    public function leaveBalances()
    {
        $this->authorize('viewAny', LeaveBalance::class);

        return view('employees.leaves.hub', ['tab' => 'balances']);
    }

    public function shifts()
    {
        $this->authorize('viewAny', Shift::class);

        return view('shifts.manage');
    }

    public function attendanceCheck()
    {
        $this->authorize('attendance-self');

        return view('attendance.check');
    }

    public function attendanceManage()
    {
        $this->authorize('viewAny', Attendance::class);

        return view('attendance.manage');
    }

    public function editAttendance(Attendance $attendance)
    {
        $this->authorize('update', $attendance);

        return view('attendance.edit', ['id' => $attendance->id]);
    }
}
