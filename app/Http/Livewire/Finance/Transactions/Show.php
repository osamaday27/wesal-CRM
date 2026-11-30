<?php

namespace App\Http\Livewire\Finance\Transactions;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Models\Transaction;
use Livewire\Component;

class Show extends Component
{
    use InteractsWithServices;

    public ?Transaction $transaction = null;

    public function mount($transactionId): void
    {
        $this->transaction = Transaction::with(['fromAccount', 'toAccount', 'item', 'client', 'addedBy'])
            ->findOrFail($transactionId);
        $this->authorize('view', $this->transaction);
    }

    public function render()
    {
        return view('livewire.finance.transactions.show', ['transaction' => $this->transaction])
            ->layout('layouts.app');
    }
}
