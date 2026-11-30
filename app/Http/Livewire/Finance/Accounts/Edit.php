<?php

namespace App\Http\Livewire\Finance\Accounts;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Http\Requests\Crm\AccountRequest;
use App\Models\Account;
use App\Services\AccountService;
use Livewire\Component;

class Edit extends Component
{
    use InteractsWithServices;

    public $account_id;
    public $name;
    public $account_number;
    public $type;
    public $opening_balance;
    public $bank;
    public $notes;
    public $is_main = false;
    public $status = true;

    protected function rules(): array
    {
        return AccountRequest::ruleset();
    }

    public function mount($id): void
    {
        $account = Account::findOrFail($id);
        $this->authorize('update', $account);

        $this->account_id = $account->id;
        $this->fill($account->only(['name', 'account_number', 'type', 'opening_balance', 'bank', 'notes']));
        $this->is_main = (bool) $account->is_main;
        $this->status  = (bool) $account->status;
    }

    public function update(AccountService $service)
    {
        $account = Account::findOrFail($this->account_id);
        $this->authorize('update', $account);

        $service->update($account, $this->validate());

        session()->flash('success', '✅ تم تحديث الحساب بنجاح');

        return redirect()->route('finance.accounts.manage');
    }

    public function render()
    {
        return view('livewire.finance.accounts.edit')->layout('layouts.app');
    }
}
