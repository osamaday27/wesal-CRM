<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\Transaction;

class TransactionsController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Transaction::class);

        return view('finance.transactions.index');
    }

    public function createExpense()
    {
        $this->authorize('create', Transaction::class);

        return view('finance.transactions.create-expense');
    }

    public function createIncome()
    {
        $this->authorize('create', Transaction::class);

        return view('finance.transactions.create-collection');
    }

    public function show(Transaction $transaction)
    {
        $this->authorize('view', $transaction);

        return view('finance.transactions.show', ['transactionId' => $transaction->id]);
    }

    public function edit(Transaction $transaction)
    {
        $this->authorize('update', $transaction);

        return view('finance.transactions.edit', ['transactionId' => $transaction->id]);
    }
}
