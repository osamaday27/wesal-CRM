<?php

namespace App\Http\Livewire\Finance\Transactions;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Http\Requests\Crm\TransactionRequest;
use App\Models\Transaction;
use App\Services\TransactionService;
use Livewire\Component;

class Edit extends Component
{
    use InteractsWithServices;

    public $transactionId;
    public $amount, $transaction_date, $from_account_id, $to_account_id, $item_id, $collection_type, $client_id, $notes;
    public $type;

    public function mount($transactionId): void
    {
        $t = Transaction::findOrFail($transactionId);
        $this->authorize('update', $t);

        $this->transactionId    = $t->id;
        $this->amount           = $t->amount;
        $this->transaction_date = $t->transaction_date?->format('Y-m-d');
        $this->from_account_id  = $t->from_account_id;
        $this->to_account_id    = $t->to_account_id;
        $this->item_id          = $t->item_id;
        $this->collection_type  = $t->collection_type;
        $this->client_id        = $t->client_id;
        $this->notes            = $t->notes;
        $this->type             = $t->type;
    }

    private function kind(): string
    {
        return $this->type === Transaction::TYPE_EXPENSE ? 'expense' : 'collection';
    }

    public function save(TransactionService $service)
    {
        $tx = Transaction::findOrFail($this->transactionId);
        $this->authorize('update', $tx);

        $data = $this->validate(
            TransactionRequest::ruleset(['kind' => $this->kind(), 'collection_type' => $this->collection_type]),
            TransactionRequest::messageset()
        );

        if (! $this->attempt(fn () => $service->update($tx, $data))) {
            return null;
        }

        session()->flash('message', '✅ تم حفظ التعديلات وتحديث الأرصدة بنجاح');

        return redirect()->route('finance.transactions.index');
    }

    public function render()
    {
        $isExpense = $this->kind() === 'expense';

        return view('livewire.finance.transactions.edit', [
            'accounts' => $this->lookups()->accounts(),
            'items'    => $isExpense ? $this->lookups()->expenseItems() : $this->lookups()->incomeItems(),
            'clients'  => $isExpense ? collect() : $this->lookups()->clients(),
        ]);
    }
}
