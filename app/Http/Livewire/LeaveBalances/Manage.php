<?php

namespace App\Http\Livewire\LeaveBalances;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Http\Requests\Crm\LeaveBalanceRequest;
use App\Models\LeaveBalance;
use App\Services\LeaveBalanceService;
use Livewire\Component;
use Livewire\WithPagination;

/** HR screen for yearly leave balances. Leave requests themselves live in the "apply" tab. */
class Manage extends Component
{
    use WithPagination, InteractsWithServices;

    protected $paginationTheme = 'bootstrap';

    public $leave_balance_id = null;
    public $employee_id = null;
    public $year;
    public $total_days = 21;
    public $used_days = 0;
    public $remaining_days = 21;
    public $annual_days = 15;
    public $casual_days = 6;
    public $shift_id = null;

    public $search = '';
    public $perPage = 10;
    public $sortField = 'year';
    public $sortDirection = 'desc';

    private const SORTABLE = ['year', 'total_days', 'used_days', 'remaining_days'];

    public function mount(): void
    {
        $this->authorize('viewAny', LeaveBalance::class);
        $this->year = now()->year;
        $this->calcRemaining();
    }

    public function updated($field): void
    {
        if (in_array($field, ['total_days', 'used_days'], true)) {
            $this->calcRemaining();
        }
        if (in_array($field, ['search', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function updatedEmployeeId($value): void
    {
        $this->shift_id = $value ? optional($this->lookups()->employees()->firstWhere('id', (int) $value))->shift_id : null;
    }

    public function calcRemaining(): void
    {
        $this->remaining_days = max(0, (int) $this->total_days - (int) $this->used_days);
    }

    public function sortBy(string $field): void
    {
        if (! in_array($field, self::SORTABLE, true)) {
            return;
        }

        $this->sortDirection = $this->sortField === $field && $this->sortDirection === 'asc' ? 'desc' : 'asc';
        $this->sortField     = $field;
    }

    public function save(LeaveBalanceService $service): void
    {
        $this->leave_balance_id ? $this->authorize('update', LeaveBalance::class) : $this->authorize('create', LeaveBalance::class);

        $data = $this->validate(LeaveBalanceRequest::ruleset(), LeaveBalanceRequest::messageset());

        if ($this->attempt(fn () => $service->save($data, $this->leave_balance_id))) {
            session()->flash('success', __('leaves_trans.balance_saved'));
            $this->resetForm();
        }
    }

    public function edit($id): void
    {
        $b = LeaveBalance::with('employee:id,shift_id')->findOrFail($id);
        $this->authorize('update', $b);

        $this->leave_balance_id = $b->id;
        $this->fill($b->only(['employee_id', 'year', 'total_days', 'used_days', 'remaining_days', 'annual_days', 'casual_days']));
        $this->shift_id = $b->employee?->shift_id;
        $this->resetValidation();
    }

    public function delete($id, LeaveBalanceService $service): void
    {
        $b = LeaveBalance::findOrFail($id);
        $this->authorize('delete', $b);
        $service->delete($b);
        session()->flash('success', __('leaves_trans.balance_deleted'));
    }

    public function resetForm(): void
    {
        $this->reset(['leave_balance_id', 'employee_id', 'total_days', 'used_days', 'annual_days', 'casual_days', 'shift_id']);
        $this->year = now()->year;
        $this->calcRemaining();
        $this->resetValidation();
    }

    public function render()
    {
        $sortField = in_array($this->sortField, self::SORTABLE, true) ? $this->sortField : 'year';
        $direction = $this->sortDirection === 'asc' ? 'asc' : 'desc';
        $perPage   = in_array((int) $this->perPage, [10, 25, 50, 100], true) ? (int) $this->perPage : 10;

        $items = LeaveBalance::with('employee:id,full_name,shift_id,job_title', 'employee.shift:id,name')
            ->when(trim($this->search) !== '', fn ($q) => $q->whereHas('employee',
                fn ($e) => $e->where('full_name', 'like', '%' . trim($this->search) . '%')))
            ->orderBy($sortField, $direction)
            ->paginate($perPage);

        return view('livewire.leave-balances.manage', [
            'items'     => $items,
            'employees' => $this->lookups()->employees(),
            'shifts'    => $this->lookups()->shifts(),
        ]);
    }
}
