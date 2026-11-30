<?php

namespace App\Http\Livewire\Employees;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Http\Requests\Crm\EmployeeRequest;
use App\Models\Employee;
use App\Services\EmployeeService;
use Livewire\Component;

class Edit extends Component
{
    use InteractsWithServices;

    public $employee_id;
    public $full_name, $employee_code, $email, $phone, $job_title, $department;
    public $employment_status, $employment_type, $salary, $hiring_date, $birth_date;
    public $gender, $address, $notes, $status;

    protected function rules(): array
    {
        return EmployeeRequest::ruleset(['id' => $this->employee_id]);
    }

    protected function messages(): array
    {
        return EmployeeRequest::messageset();
    }

    public function mount($id): void
    {
        $employee = Employee::findOrFail($id);
        $this->authorize('update', $employee);

        $this->employee_id = $employee->id;
        $this->fill($employee->only([
            'full_name', 'employee_code', 'email', 'phone', 'job_title', 'department',
            'employment_status', 'employment_type', 'salary', 'gender', 'address', 'notes', 'status',
        ]));
        $this->hiring_date = $employee->hiring_date?->format('Y-m-d');
        $this->birth_date  = $employee->birth_date?->format('Y-m-d');
    }

    public function update(EmployeeService $service)
    {
        $employee = Employee::findOrFail($this->employee_id);
        $this->authorize('update', $employee);

        $service->update($employee, $this->validate());

        session()->flash('success', 'تم تحديث بيانات الموظف بنجاح.');

        return redirect()->route('employees.index');
    }

    public function render()
    {
        return view('livewire.employees.edit');
    }
}
