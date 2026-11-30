<?php

namespace App\Http\Livewire\Employees\Leaves;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Models\Leave;
use App\Models\LeaveBalance;
use App\Services\LeaveService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination, InteractsWithServices;

    protected $paginationTheme = 'bootstrap';

    protected $listeners = ['leaveAdded' => '$refresh'];

    public $search = '';
    public $filterStatus = '';
    public $filterType = '';

    protected $queryString = [
        'filterStatus' => ['except' => '', 'as' => 'status'],
        'filterType'   => ['except' => '', 'as' => 'type'],
    ];

    public function mount(): void
    {
        abort_unless(Auth::user()->can('viewAny', Leave::class) || Auth::user()->employee_id, 403);
    }

    public function updating($field): void
    {
        if (in_array($field, ['search', 'filterStatus', 'filterType'], true)) {
            $this->resetPage();
        }
    }

    public function approve($id, LeaveService $service): void
    {
        $this->transition((int) $id, 'approved', 'approve', $service);
    }

    public function reject($id, LeaveService $service): void
    {
        $this->transition((int) $id, 'rejected', 'approve', $service);
    }

    /** Employees may cancel their own pending requests; HR may cancel any. */
    public function cancel($id, LeaveService $service): void
    {
        $this->transition((int) $id, 'cancelled', 'update', $service);
    }

    private function transition(int $id, string $status, string $ability, LeaveService $service): void
    {
        $leave = Leave::findOrFail($id);
        $this->authorize($ability, $leave);

        $this->attempt(function () use ($service, $leave, $status) {
            $service->changeStatus($leave, $status);
            session()->flash('success', __($status === 'cancelled' ? 'leaves_trans.cancelled' : 'leaves_trans.status_updated'));
        });
    }

    /** Base scope: HR sees everyone, staff only see their own requests. */
    private function scoped()
    {
        $user = Auth::user();

        return Leave::query()
            ->when(! $user->can('viewAny', Leave::class), fn ($q) => $q->where('employee_id', $user->employee_id));
    }

    public function render()
    {
        $search = trim((string) $this->search);

        $leaves = $this->scoped()
            ->with('employee:id,full_name,job_title,avatar')
            ->when($search !== '', fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('full_name', 'like', "%{$search}%")))
            ->when(in_array($this->filterStatus, Leave::STATUSES, true), fn ($q) => $q->where('status', $this->filterStatus))
            ->when(in_array($this->filterType, Leave::TYPES, true), fn ($q) => $q->where('leave_type', $this->filterType))
            ->latest()
            ->paginate(12);

        $stats = $this->scoped()->select('status', DB::raw('COUNT(*) AS c'))->groupBy('status')->pluck('c', 'status');

        // One query for all balances on the page, keyed for O(1) lookup in the view.
        $balances = LeaveBalance::query()
            ->whereIn('employee_id', $leaves->pluck('employee_id')->unique())
            ->where('year', now()->year)
            ->get()
            ->keyBy('employee_id');

        return view('livewire.employees.leaves.index', [
            'leaves'     => $leaves,
            'balances'   => $balances,
            'stats'      => [
                'total'    => (int) $stats->sum(),
                'pending'  => (int) ($stats['pending'] ?? 0),
                'approved' => (int) ($stats['approved'] ?? 0),
                'rejected' => (int) ($stats['rejected'] ?? 0),
            ],
            'canApprove' => Auth::user()->can('update', Leave::class),
            'types'      => Leave::TYPES,
            'statuses'   => Leave::STATUSES,
        ]);
    }
}
