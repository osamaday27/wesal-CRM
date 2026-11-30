<?php

namespace App\Http\Livewire\Shifts;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Http\Requests\Crm\ShiftRequest;
use App\Models\Employee;
use App\Models\Shift;
use App\Services\ShiftService;
use Carbon\Carbon;
use Livewire\Component;

class Manage extends Component
{
    use InteractsWithServices;

    public $shift_id;
    public $name = '';
    public $days = [];
    public $start_time = '';
    public $end_time   = '';
    public $leave_allowance = 0;
    public $employee_ids = [];

    protected function rules(): array
    {
        return ShiftRequest::ruleset();
    }

    protected function messages(): array
    {
        return ShiftRequest::messageset();
    }

    public function mount(): void
    {
        $this->authorize('viewAny', Shift::class);
    }

    private function normalizeTime(?string $val): ?string
    {
        if (! $val) {
            return null;
        }
        if (preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $val)) {
            return substr($val, 0, 5);
        }

        return rescue(fn () => Carbon::parse($val)->format('H:i'), $val, false);
    }

    public function updatedStartTime($value): void
    {
        $this->start_time = $this->normalizeTime($value);
    }

    public function updatedEndTime($value): void
    {
        $this->end_time = $this->normalizeTime($value);
    }

    public function save(ShiftService $service): void
    {
        $this->shift_id ? $this->authorize('update', Shift::class) : $this->authorize('create', Shift::class);

        $this->start_time = $this->normalizeTime($this->start_time);
        $this->end_time   = $this->normalizeTime($this->end_time);
        $data = $this->validate();

        if ($this->attempt(fn () => $service->save($data, $this->employee_ids, $this->shift_id))) {
            $this->resetForm();
            session()->flash('success', 'تم حفظ الشيفت بنجاح');
        }
    }

    public function edit($id): void
    {
        $shift = Shift::findOrFail($id);
        $this->authorize('update', $shift);

        $this->shift_id        = $shift->id;
        $this->name            = $shift->name;
        $this->days            = is_array($shift->days) ? $shift->days : [];
        $this->start_time      = $shift->start_time ? Carbon::parse($shift->start_time)->format('H:i') : '';
        $this->end_time        = $shift->end_time ? Carbon::parse($shift->end_time)->format('H:i') : '';
        $this->leave_allowance = (int) $shift->leave_allowance;
        $this->employee_ids    = Employee::where('shift_id', $shift->id)->pluck('id')->all();
    }

    public function delete($id, ShiftService $service): void
    {
        $shift = Shift::findOrFail($id);
        $this->authorize('delete', $shift);
        $service->delete($shift);
        session()->flash('success', 'تم حذف الشيفت بنجاح');
    }

    public function resetForm(): void
    {
        $this->reset(['shift_id', 'name', 'days', 'start_time', 'end_time', 'leave_allowance', 'employee_ids']);
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.shifts.manage', [
            'shifts'       => Shift::with('employees:id,full_name,shift_id')->orderBy('name')->get(),
            'allEmployees' => $this->lookups()->employees(),
        ]);
    }
}
