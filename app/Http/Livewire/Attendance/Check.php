<?php

namespace App\Http\Livewire\Attendance;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Services\AttendanceService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/** Self-service clock in/out for the logged-in user's own employee record only. */
class Check extends Component
{
    use InteractsWithServices;

    public $attendanceToday = null;

    public function mount(AttendanceService $service): void
    {
        $employeeId = Auth::user()->employee_id;
        $this->attendanceToday = $employeeId ? $service->today($employeeId) : null;
    }

    public function checkIn(AttendanceService $service): void
    {
        if (! $this->guardEmployee()) {
            return;
        }

        $this->attempt(function () use ($service) {
            $this->attendanceToday = $service->checkIn(Auth::user()->employee_id);
            session()->flash('success', 'تم تسجيل الحضور بنجاح.');
        });
    }

    public function checkOut(AttendanceService $service): void
    {
        if (! $this->guardEmployee()) {
            return;
        }

        $this->attempt(function () use ($service) {
            $this->attendanceToday = $service->checkOut(Auth::user()->employee_id);
            session()->flash('success', 'تم تسجيل الانصراف بنجاح.');
        });
    }

    private function guardEmployee(): bool
    {
        if (! Auth::user()->employee_id) {
            session()->flash('error', 'لا يوجد موظف مرتبط بهذا الحساب.');

            return false;
        }

        $this->authorize('attendance-self');

        return true;
    }

    public function render()
    {
        return view('livewire.attendance.check', ['attendanceToday' => $this->attendanceToday]);
    }
}
