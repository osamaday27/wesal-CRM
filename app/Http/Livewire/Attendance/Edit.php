<?php

namespace App\Http\Livewire\Attendance;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Http\Requests\Crm\AttendanceRequest;
use App\Models\Attendance;
use App\Services\AttendanceService;
use Livewire\Component;

class Edit extends Component
{
    use InteractsWithServices;

    public $attendance_id;
    public $employee_id;
    public $check_in;
    public $check_out;
    public $hours;
    public $date;

    protected function rules(): array
    {
        return AttendanceRequest::ruleset();
    }

    protected function messages(): array
    {
        return AttendanceRequest::messageset();
    }

    public function mount($id): void
    {
        $attendance = Attendance::findOrFail($id);
        $this->authorize('update', $attendance);

        $this->attendance_id = $attendance->id;
        $this->employee_id   = $attendance->employee_id;
        $this->check_in      = $attendance->check_in?->format('H:i');
        $this->check_out     = $attendance->check_out?->format('H:i');
        $this->hours         = $attendance->hours;
        $this->date          = $attendance->attendance_date?->format('Y-m-d');
    }

    public function save(AttendanceService $service)
    {
        $attendance = Attendance::findOrFail($this->attendance_id);
        $this->authorize('update', $attendance);

        $service->update($attendance, $this->validate());

        session()->flash('success', 'تم تعديل بيانات الحضور والانصراف بنجاح ✅');

        return redirect()->route('attendance.manage');
    }

    public function render()
    {
        return view('livewire.attendance.edit', ['employees' => $this->lookups()->employees()])
            ->layout('layouts.master');
    }
}
