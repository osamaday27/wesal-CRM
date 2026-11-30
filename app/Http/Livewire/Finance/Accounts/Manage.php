<?php

namespace App\Http\Livewire\Finance\Accounts;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Http\Requests\Crm\AccountRequest;
use App\Models\Account;
use App\Services\AccountService;
use Livewire\Component;
use Livewire\WithPagination;

class Manage extends Component
{
    use WithPagination, InteractsWithServices;

    protected $paginationTheme = 'bootstrap';

    public $account_id;
    public $name;
    public $account_number;
    public $type;
    public $opening_balance;
    public $bank;
    public $notes;
    public $is_main = false;
    public $status = true;
    public $search = '';

    protected function rules(): array
    {
        return AccountRequest::ruleset();
    }

    public function mount(): void
    {
        $this->authorize('viewAny', Account::class);
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function save(AccountService $service): void
    {
        $data = $this->validate();

        if ($this->account_id) {
            $account = Account::findOrFail($this->account_id);
            $this->authorize('update', $account);
            $service->update($account, $data);
            session()->flash('message', 'تم تحديث الحساب بنجاح');
            $this->dispatchBrowserEvent('accountUpdated');
        } else {
            $this->authorize('create', Account::class);
            $service->create($data);
            session()->flash('message', 'تم إضافة الحساب بنجاح');
            $this->dispatchBrowserEvent('accountAdded');
        }

        $this->resetInputs();
    }

    public function edit($id): void
    {
        $acc = Account::findOrFail($id);
        $this->authorize('update', $acc);

        $this->account_id = $acc->id;
        $this->fill($acc->only(['name', 'account_number', 'type', 'opening_balance', 'bank', 'notes']));
        $this->is_main = (bool) $acc->is_main;
        $this->status  = (bool) $acc->status;
    }

    public function delete($id, AccountService $service): void
    {
        $account = Account::findOrFail($id);
        $this->authorize('delete', $account);

        $this->attempt(function () use ($service, $account) {
            $service->delete($account);
            session()->flash('message', 'تم حذف الحساب بنجاح.');
            $this->dispatchBrowserEvent('accountDeleted');
        });
    }

    public function resetInputs(): void
    {
        $this->reset(['account_id', 'name', 'account_number', 'type', 'opening_balance', 'bank', 'notes', 'is_main', 'status']);
        $this->resetValidation();
    }

    public function render()
    {
        $accounts = Account::query()
            ->when(trim($this->search) !== '', function ($query) {
                $s = '%' . trim($this->search) . '%';
                $query->where(fn ($q) => $q->where('name', 'like', $s)
                    ->orWhere('account_number', 'like', $s)
                    ->orWhere('type', 'like', $s)
                    ->orWhere('bank', 'like', $s));
            })
            ->latest()
            ->paginate(10);

        return view('livewire.finance.accounts.manage', compact('accounts'));
    }
}
