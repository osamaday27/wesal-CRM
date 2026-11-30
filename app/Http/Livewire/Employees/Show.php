<?php

namespace App\Http\Livewire\Employees;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Models\Employee;
use Livewire\Component;

class Show extends Component
{
    use InteractsWithServices;

    public Employee $employee;

    public function mount($id): void
    {
        $this->employee = Employee::with('shift:id,name')->findOrFail($id);
        $this->authorize('view', $this->employee);
    }

    public function render()
    {
        return view('livewire.employees.show', ['employee' => $this->employee]);
    }
}
