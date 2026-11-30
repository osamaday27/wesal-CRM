<?php

namespace App\Http\Controllers\Wesal;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Item;
use App\Models\Transaction;

/** Hosts the finance pages; all data work happens in the Livewire components/services. */
class FinanceController extends Controller
{
    public function index()
    {
        $this->authorize('viewAny', Transaction::class);

        return view('finance.index');
    }

    public function settings()
    {
        $this->authorize('viewAny', Account::class);

        return view('finance.settings');
    }

    public function accounts()
    {
        $this->authorize('viewAny', Account::class);

        return view('finance.accounts.manage');
    }

    public function editAccount(Account $account)
    {
        $this->authorize('update', $account);

        return view('finance.accounts.edit', ['id' => $account->id]);
    }

    public function items()
    {
        $this->authorize('viewAny', Item::class);

        return view('finance.items.index');
    }

    public function editItem(Item $item)
    {
        $this->authorize('update', $item);

        return view('finance.items.edit', ['id' => $item->id]);
    }
}
