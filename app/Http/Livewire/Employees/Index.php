<?php

namespace App\Http\Livewire\Employees;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Models\Employee;
use App\Services\EmployeeService;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination, InteractsWithServices;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $deleteId = null;

    public function mount(): void
    {
        $this->authorize('viewAny', Employee::class);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function confirmDelete($id): void
    {
        $this->authorize('delete', Employee::class);
        $this->deleteId = (int) $id;
        $this->dispatchBrowserEvent('showDeleteModal');
    }

    public function delete(EmployeeService $service): void
    {
        $employee = $this->deleteId ? Employee::find($this->deleteId) : null;

        if ($employee) {
            $this->authorize('delete', $employee);
            $service->delete($employee);
            session()->flash('message', '✅ تم حذف الموظف بنجاح');
        }

        $this->deleteId = null;
        $this->dispatchBrowserEvent('hideDeleteModal');
    }

    public function render()
    {
        $employees = Employee::query()
            ->with('shift:id,name')
            ->when(trim($this->search) !== '', function ($query) {
                $s = '%' . trim($this->search) . '%';
                // Grouped so the OR conditions cannot bypass the soft-delete scope.
                $query->where(fn ($q) => $q->where('full_name', 'like', $s)
                    ->orWhere('employee_code', 'like', $s)
                    ->orWhere('email', 'like', $s));
            })
            ->orderByDesc('id')
            ->paginate(10);

        return view('livewire.employees.index', compact('employees'));
    }
}
