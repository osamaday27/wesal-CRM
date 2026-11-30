<?php

namespace App\Http\Livewire\Employees\Salaries;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Http\Requests\Crm\SalaryRequest;
use App\Models\Salary;
use App\Services\SalaryService;
use Livewire\Component;

class Edit extends Component
{
    use InteractsWithServices;

    public $salaryId;
    public $employee_id, $month, $basic_salary, $allowances, $deductions, $net_salary, $status, $notes;

    public function mount($salaryId): void
    {
        $salary = Salary::findOrFail($salaryId);
        $this->authorize('update', $salary);

        $this->salaryId = $salary->id;
        $this->fill($salary->only(['employee_id', 'month', 'basic_salary', 'allowances', 'deductions', 'net_salary', 'status', 'notes']));
    }

    public function updated($property): void
    {
        if (in_array($property, ['basic_salary', 'allowances', 'deductions'], true)) {
            $this->net_salary = app(SalaryService::class)->net($this->basic_salary, $this->allowances, $this->deductions);
        }
    }

    public function update(SalaryService $service): void
    {
        $salary = Salary::findOrFail($this->salaryId);
        $this->authorize('update', $salary);

        $data  = $this->validate(SalaryRequest::ruleset(), SalaryRequest::messageset());
        $saved = $this->attempt(fn () => $service->save($data, $salary->id));

        if ($saved) {
            $this->net_salary = $saved->net_salary;
            session()->flash('success', 'تم تحديث المرتب بنجاح ✅');
            $this->emit('salaryUpdated');
        }
    }

    public function render()
    {
        return view('livewire.employees.salaries.edit', ['employees' => $this->lookups()->employees()]);
    }
}
