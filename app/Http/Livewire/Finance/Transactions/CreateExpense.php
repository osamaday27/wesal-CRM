<?php

namespace App\Http\Livewire\Finance\Transactions;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Http\Livewire\Finance\Transactions\Concerns\AccountSearch;
use App\Http\Requests\Crm\TransactionRequest;
use App\Models\Transaction;
use App\Services\TransactionService;
use Livewire\Component;

class CreateExpense extends Component
{
    use InteractsWithServices, AccountSearch;

    public $from_account_id, $to_account_id;
    public $item_id, $amount, $transaction_date, $notes;

    public function mount(): void
    {
        $this->authorize('create', Transaction::class);
        $this->transaction_date = now()->format('Y-m-d');
    }

    public function save(TransactionService $service)
    {
        $this->authorize('create', Transaction::class);

        $data = $this->validate(TransactionRequest::ruleset(['kind' => 'expense']), TransactionRequest::messageset());

        if (! $this->attempt(fn () => $service->createExpense($data, (int) auth()->id()))) {
            return null;
        }

        session()->flash('success', '✅ تم حفظ المصروف وتحديث الأرصدة بنجاح');

        return redirect()->route('finance.transactions.index');
    }

    public function render()
    {
        return view('livewire.finance.transactions.create-expense', [
            'items'        => $this->lookups()->expenseItems(),
            'fromAccounts' => $this->filterAccounts((string) $this->searchFromAccount),
            'toAccounts'   => $this->filterAccounts((string) $this->searchToAccount),
        ]);
    }
}
