<?php

namespace App\Http\Livewire\Employees;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Http\Requests\Crm\EmployeeRequest;
use App\Models\Employee;
use App\Services\EmployeeService;
use Livewire\Component;

class Create extends Component
{
    use InteractsWithServices;

    public $full_name;
    public $employee_code;
    public $email;
    public $phone;
    public $job_title;
    public $department;
    public $employment_status;
    public $employment_type;
    public $salary;
    public $hiring_date;
    public $birth_date;
    public $gender;
    public $address;
    public $notes;
    public $status = 'مفعل';

    protected function rules(): array
    {
        return EmployeeRequest::ruleset(['strict' => true]);
    }

    protected function messages(): array
    {
        return EmployeeRequest::messageset();
    }

    public function mount(): void
    {
        $this->authorize('create', Employee::class);
    }

    public function save(EmployeeService $service): void
    {
        $this->authorize('create', Employee::class);
        $service->create($this->validate());

        session()->flash('success', '✅ تم إضافة الموظف بنجاح.');
        $this->reset();
    }

    public function render()
    {
        return view('livewire.employees.create')->layout('layouts.master');
    }
}
