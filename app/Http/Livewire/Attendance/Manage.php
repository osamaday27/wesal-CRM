<?php

namespace App\Http\Livewire\Attendance;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Models\Attendance;
use Carbon\Carbon;
use Livewire\Component;
use Livewire\WithPagination;

class Manage extends Component
{
    use WithPagination, InteractsWithServices;

    protected $paginationTheme = 'bootstrap';

    public $filterDate;

    public function mount(): void
    {
        $this->authorize('viewAny', Attendance::class);
        $this->filterDate = Carbon::today()->toDateString();
    }

    public function updatingFilterDate(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $date = rescue(fn () => Carbon::parse($this->filterDate)->toDateString(), Carbon::today()->toDateString(), false);

        $attendances = Attendance::with('employee:id,full_name,employee_code')
            ->whereDate('attendance_date', $date)
            ->orderBy('check_in')
            ->paginate(10);

        return view('livewire.attendance.manage', compact('attendances'));
    }
}
