<?php

namespace App\Http\Livewire\Contracts;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Models\Contract;
use App\Services\ContractService;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination, InteractsWithServices;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $type = '';
    public $status = '';
    public $perPage = 10;

    public array $types = [];

    public ?int $deleteId = null;

    protected $queryString = ['search' => ['except' => ''], 'type' => ['except' => ''], 'status' => ['except' => '']];

    public function mount(): void
    {
        $this->authorize('viewAny', Contract::class);
        $this->types = Contract::TYPES;
    }

    public function updated($field): void
    {
        if (in_array($field, ['search', 'type', 'status', 'perPage'], true)) {
            $this->resetPage();
        }
    }

    public function confirmDelete(int $id): void
    {
        $this->authorize('delete', Contract::class);
        $this->deleteId = $id;
        $this->dispatchBrowserEvent('contracts-open-delete');
    }

    public function cancelDelete(): void
    {
        $this->reset('deleteId');
        $this->dispatchBrowserEvent('contracts-close-delete');
    }

    public function deleteConfirmed(ContractService $service): void
    {
        $contract = $this->deleteId ? Contract::find($this->deleteId) : null;

        if ($contract) {
            $this->authorize('delete', $contract);
            $service->delete($contract);
            session()->flash('success', 'تم حذف العقد بنجاح.');
        } else {
            session()->flash('error', 'العقد غير موجود.');
        }

        $this->reset('deleteId');
        $this->dispatchBrowserEvent('contracts-close-delete');
        $this->resetPage();
    }

    public function render()
    {
        $perPage = in_array((int) $this->perPage, [10, 25, 50, 100], true) ? (int) $this->perPage : 10;

        $contracts = Contract::query()
            ->with(['client:id,name', 'project:id,name', 'offer:id,status'])
            ->withCount(['items', 'payments'])
            ->withSum('payments as paid_sum', 'amount')
            ->when(trim($this->search) !== '', function ($q) {
                $s = trim($this->search);
                $q->where(fn ($qq) => $qq->where('id', ctype_digit($s) ? (int) $s : 0)
                    ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%{$s}%")));
            })
            ->when($this->type, fn ($q) => $q->where('type', $this->type))
            ->when($this->status, fn ($q) => $q->where('status', $this->status))
            ->latest('id')
            ->paginate($perPage);

        return view('livewire.contracts.index', ['contracts' => $contracts, 'types' => $this->types]);
    }
}
