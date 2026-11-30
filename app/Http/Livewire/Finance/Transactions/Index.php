<?php

namespace App\Http\Livewire\Finance\Transactions;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Models\Transaction;
use App\Services\TransactionService;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination, InteractsWithServices;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $deleteId = null;

    protected $listeners = ['deleteConfirmed' => 'delete'];

    public function mount(): void
    {
        $this->authorize('viewAny', Transaction::class);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function confirmDelete($id): void
    {
        $this->authorize('delete', Transaction::class);
        $this->deleteId = (int) $id;
        $this->dispatchBrowserEvent('showDeleteModal');
    }

    public function delete(TransactionService $service): void
    {
        $tx = $this->deleteId ? Transaction::find($this->deleteId) : null;

        if ($tx) {
            $this->authorize('delete', $tx);
            $this->attempt(function () use ($service, $tx) {
                $service->delete($tx);
                session()->flash('message', '✅ تم حذف الحركة وتعديل الأرصدة بنجاح');
            });
        }

        $this->deleteId = null;
        $this->dispatchBrowserEvent('hideDeleteModal');
    }

    public function render()
    {
        $transactions = Transaction::with(['fromAccount:id,name', 'toAccount:id,name', 'item:id,name', 'client:id,name'])
            ->when(trim($this->search) !== '', function ($q) {
                $s = '%' . trim($this->search) . '%';
                $q->where(fn ($qq) => $qq->where('notes', 'like', $s)
                    ->orWhere('collection_type', 'like', $s)
                    ->orWhere('amount', 'like', $s));
            })
            ->latest()
            ->paginate(10);

        return view('livewire.finance.transactions.index', compact('transactions'));
    }
}
