<?php

namespace App\Http\Livewire\Employees\Salaries;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Http\Requests\Crm\SalaryRequest;
use App\Models\Salary;
use App\Services\SalaryService;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination, InteractsWithServices;

    protected $paginationTheme = 'bootstrap';

    public $salary_id = null;
    public $employee_id = '';
    public $month = '';
    public $basic_salary = null;
    public $allowances = 0;
    public $deductions = 0;
    public $net_salary = 0;
    public $status = 'pending';
    public $notes = '';

    public $search = '';
    public $filter_status = '';
    public $filter_month = '';

    public function mount(): void
    {
        $this->authorize('viewAny', Salary::class);
    }

    public function updated($field): void
    {
        if (in_array($field, ['basic_salary', 'allowances', 'deductions'], true)) {
            $this->recalcNet();
        }
        if (in_array($field, ['search', 'filter_status', 'filter_month'], true)) {
            $this->resetPage();
        }
    }

    public function recalcNet(): void
    {
        $this->net_salary = app(SalaryService::class)->net($this->basic_salary, $this->allowances, $this->deductions);
    }

    public function updatedEmployeeId($value): void
    {
        if ($value && $this->salary_id === null) {
            $emp = $this->lookups()->employees()->firstWhere('id', (int) $value);
            if ($emp && $emp->basic_salary !== null) {
                $this->basic_salary = (float) $emp->basic_salary;
                $this->recalcNet();
            }
        }
    }

    public function save(SalaryService $service): void
    {
        $this->salary_id ? $this->authorize('update', Salary::class) : $this->authorize('create', Salary::class);

        $data = $this->validate(SalaryRequest::ruleset(), SalaryRequest::messageset());

        if ($this->attempt(fn () => $service->save($data, $this->salary_id))) {
            $this->resetInput();
            session()->flash('success', 'تم الحفظ بنجاح');
        }
    }

    public function edit($id): void
    {
        $s = Salary::findOrFail($id);
        $this->authorize('update', $s);

        $this->salary_id    = $s->id;
        $this->employee_id  = $s->employee_id;
        $this->month        = $s->month;
        $this->basic_salary = (float) $s->basic_salary;
        $this->allowances   = (float) $s->allowances;
        $this->deductions   = (float) $s->deductions;
        $this->net_salary   = (float) $s->net_salary;
        $this->status       = $s->status;
        $this->notes        = $s->notes;
    }

    public function delete($id, SalaryService $service): void
    {
        $salary = Salary::findOrFail($id);
        $this->authorize('delete', $salary);
        $service->delete($salary);
        session()->flash('success', 'تم حذف السجل');
    }

    public function resetInput(): void
    {
        $this->reset(['salary_id', 'employee_id', 'month', 'basic_salary', 'allowances', 'deductions', 'net_salary', 'status', 'notes']);
        $this->resetValidation();
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'filter_status', 'filter_month']);
        $this->resetPage();
    }

    public function render()
    {
        $term = trim((string) $this->search);

        $salaries = Salary::with('employee:id,full_name')
            ->when($term !== '', function ($q) use ($term) {
                $like = '%' . $term . '%';
                $q->where(fn ($qq) => $qq->whereHas('employee', fn ($e) => $e->where('full_name', 'like', $like))
                    ->orWhere('month', 'like', $like));
            })
            ->when($this->filter_status, fn ($q) => $q->where('status', $this->filter_status))
            ->when($this->filter_month, fn ($q) => $q->where('month', $this->filter_month))
            ->orderByDesc('id')
            ->paginate(15);

        return view('livewire.employees.salaries.index', [
            'salaries'  => $salaries,
            'employees' => $this->lookups()->employees(),
        ]);
    }
}
