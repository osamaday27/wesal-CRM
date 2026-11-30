<?php

namespace App\Http\Livewire\Employees\Leaves;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Http\Requests\Crm\LeaveRequest;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\LeaveBalance;
use App\Services\LeaveService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Single leave form for everyone: employees file for themselves; HR (leaves-create/edit)
 * may file for any employee and approve on entry.
 */
class Create extends Component
{
    use InteractsWithServices;

    public $leave_id = null;

    public $leave_type = 'annual';
    public $start_date;
    public $end_date;
    public $reason;
    public $leave_status = 'pending';

    /** Aliases bound by the Blade form. */
    public $leave_employee_id = null;
    public $leave_shift_id    = null;
    public $leave_start_date  = null;
    public $leave_end_date    = null;

    public function mount($leave_id = null): void
    {
        $this->authorize('create', Leave::class);
        $this->leave_employee_id = Auth::user()->employee_id;

        if ($leave_id) {
            $this->loadLeave($leave_id);
        }
    }

    private function canFileForOthers(): bool
    {
        return Auth::user()->can('createForOthers', Leave::class);
    }

    private function canApprove(): bool
    {
        return Auth::user()->can('update', Leave::class);
    }

    public function setType(string $type): void
    {
        if (in_array($type, Leave::TYPES, true)) {
            $this->leave_type = $type;
        }
    }

    public function updatedLeaveEmployeeId($val): void
    {
        if (! $this->canFileForOthers()) {
            $this->leave_employee_id = Auth::user()->employee_id;
        }

        $this->leave_shift_id = $this->leave_employee_id
            ? Employee::whereKey($this->leave_employee_id)->value('shift_id')
            : null;
    }

    public function loadLeave($id): void
    {
        $leave = Leave::findOrFail($id);
        $this->authorize('update', $leave);

        $this->leave_id          = $leave->id;
        $this->leave_employee_id = $leave->employee_id;
        $this->leave_type        = $leave->leave_type;
        $this->start_date        = $this->leave_start_date = $leave->start_date?->format('Y-m-d');
        $this->end_date          = $this->leave_end_date   = $leave->end_date?->format('Y-m-d');
        $this->reason            = $leave->reason;
        $this->leave_shift_id    = $leave->shift_id;
        $this->leave_status      = $leave->status;
    }

    public function saveLeave(LeaveService $service): void
    {
        $this->save($service);
    }

    public function save(LeaveService $service): void
    {
        if ($this->leave_start_date !== null) {
            $this->start_date = $this->leave_start_date;
        }
        if ($this->leave_end_date !== null) {
            $this->end_date = $this->leave_end_date;
        }

        $rules = LeaveRequest::ruleset();
        if ($this->canApprove()) {
            $rules['leave_status'] = ['required', Rule::in(['pending', 'approved'])];
        }
        $this->validate($rules, LeaveRequest::messageset());

        $employeeId = $this->canFileForOthers()
            ? ($this->leave_employee_id ?: Auth::user()->employee_id)
            : Auth::user()->employee_id;

        if (! $employeeId) {
            $this->addError('leave_employee_id', __('leaves_trans.select_employee'));

            return;
        }

        $existing = $this->leave_id ? Leave::findOrFail($this->leave_id) : null;
        $existing ? $this->authorize('update', $existing) : $this->authorize('create', Leave::class);

        $saved = $this->attempt(fn () => $service->save([
            'employee_id' => $employeeId,
            'leave_type'  => $this->leave_type,
            'start_date'  => $this->start_date,
            'end_date'    => $this->end_date,
            'reason'      => $this->reason,
            'shift_id'    => $this->leave_shift_id,
            'status'      => $this->canApprove() ? $this->leave_status : 'pending',
        ], $existing));

        if (! $saved) {
            return;
        }

        session()->flash('success', __('leaves_trans.saved'));
        $this->emit('leaveAdded');
        $this->resetForm();
    }

    public function resetForm(): void
    {
        $this->reset(['leave_id', 'leave_type', 'start_date', 'end_date', 'reason', 'leave_shift_id', 'leave_start_date', 'leave_end_date', 'leave_status']);
        $this->resetValidation();
    }

    /** Live preview: requested days and the selected employee's balance for that year. */
    private function preview(): array
    {
        $days = null;
        try {
            if ($this->leave_start_date && $this->leave_end_date && $this->leave_end_date >= $this->leave_start_date) {
                $days = app(LeaveService::class)->days($this->leave_start_date, $this->leave_end_date);
            }
        } catch (\Throwable) {
            $days = null;
        }

        $employeeId = $this->leave_employee_id ?: Auth::user()->employee_id;
        $year       = $this->leave_start_date ? rescue(fn () => Carbon::parse($this->leave_start_date)->year, now()->year, false) : now()->year;
        $balance    = $employeeId
            ? LeaveBalance::where('employee_id', $employeeId)->where('year', $year)->first()
            : null;

        $consumes  = in_array($this->leave_type, ['annual', 'casual'], true);
        $typeLeft  = $balance ? ($this->leave_type === 'casual' ? $balance->casual_days : $balance->annual_days) : null;
        $afterType = ($consumes && $balance && $days) ? $typeLeft - $days : $typeLeft;

        return compact('days', 'balance', 'year', 'consumes', 'typeLeft', 'afterType');
    }

    public function render()
    {
        return view('livewire.employees.leaves.create', array_merge($this->preview(), [
            'employees'       => $this->canFileForOthers()
                ? $this->lookups()->employees()
                : $this->lookups()->employees()->where('id', Auth::user()->employee_id)->values(),
            'shifts'          => $this->lookups()->shifts(),
            'canFileForOthers'=> $this->canFileForOthers(),
            'canApprove'      => $this->canApprove(),
            'types'           => Leave::TYPES,
        ]));
    }
}
