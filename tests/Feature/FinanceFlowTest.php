<?php

namespace Tests\Feature;

use App\Http\Livewire\Finance\Accounts\Manage as AccountsManage;
use App\Http\Livewire\Finance\Transactions\CreateCollection;
use App\Http\Livewire\Finance\Transactions\CreateExpense;
use App\Http\Livewire\Finance\Transactions\Edit;
use App\Http\Livewire\Finance\Transactions\Index;
use App\Models\Account;
use App\Models\Transaction;
use App\Services\TransactionService;
use Livewire\Livewire;
use Tests\TestCase;

class FinanceFlowTest extends TestCase
{
    public function test_expense_moves_money_between_accounts(): void
    {
        [$from, $to, $item] = [$this->makeAccount(1000), $this->makeAccount(0), $this->makeItem('مصروف')];
        $this->actingAs($this->userWith(['finance-create']));

        Livewire::test(CreateExpense::class)
            ->set('from_account_id', $from->id)
            ->set('to_account_id', $to->id)
            ->set('item_id', $item->id)
            ->set('amount', 250.50)
            ->set('transaction_date', '2026-01-10')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('finance.transactions.index'));

        $this->assertEquals(749.50, (float) $from->fresh()->current_balance);
        $this->assertEquals(250.50, (float) $to->fresh()->current_balance);
        $this->assertDatabaseHas('transactions', ['type' => Transaction::TYPE_EXPENSE, 'amount' => 250.50]);
    }

    public function test_insufficient_balance_rolls_back_everything(): void
    {
        [$from, $to, $item] = [$this->makeAccount(100), $this->makeAccount(0), $this->makeItem('مصروف')];
        $this->actingAs($this->userWith(['finance-create']));

        Livewire::test(CreateExpense::class)
            ->set('from_account_id', $from->id)->set('to_account_id', $to->id)
            ->set('item_id', $item->id)->set('amount', 500)->set('transaction_date', '2026-01-10')
            ->call('save')
            ->assertHasErrors(['amount']);

        $this->assertSame(0, Transaction::count());
        $this->assertEquals(100, (float) $from->fresh()->current_balance);
        $this->assertEquals(0, (float) $to->fresh()->current_balance);
    }

    public function test_expense_rejects_income_item_and_same_account(): void
    {
        $acc = $this->makeAccount(100);
        $this->actingAs($this->userWith(['finance-create']));

        Livewire::test(CreateExpense::class)
            ->set('from_account_id', $acc->id)->set('to_account_id', $acc->id)
            ->set('item_id', $this->makeItem('إيراد')->id)->set('amount', 10)->set('transaction_date', '2026-01-10')
            ->call('save')
            ->assertHasErrors(['from_account_id', 'item_id']);
    }

    public function test_client_collection_requires_client(): void
    {
        [$from, $to, $item] = [$this->makeAccount(100), $this->makeAccount(0), $this->makeItem('إيراد')];
        $this->actingAs($this->userWith(['finance-create']));

        $component = Livewire::test(CreateCollection::class)
            ->set('from_account_id', $from->id)->set('to_account_id', $to->id)
            ->set('item_id', $item->id)->set('amount', 40)->set('transaction_date', '2026-01-10')
            ->set('collection_type', 'تحصيل من عميل')
            ->call('save')
            ->assertHasErrors(['client_id']);

        $client = $this->makeClient();
        $component->set('client_id', $client->id)->call('save')->assertHasNoErrors();

        $this->assertDatabaseHas('transactions', ['type' => Transaction::TYPE_COLLECTION, 'client_id' => $client->id]);
    }

    public function test_edit_reverts_old_effect_and_applies_new_one(): void
    {
        [$a, $b, $c, $item] = [$this->makeAccount(1000), $this->makeAccount(0), $this->makeAccount(0), $this->makeItem('مصروف')];
        $user = $this->userWith(['finance-create', 'finance-edit']);
        $tx = app(TransactionService::class)->createExpense([
            'from_account_id' => $a->id, 'to_account_id' => $b->id, 'item_id' => $item->id,
            'amount' => 300, 'transaction_date' => '2026-01-01',
        ], $user->id);

        $this->actingAs($user);
        Livewire::test(Edit::class, ['transactionId' => $tx->id])
            ->set('to_account_id', $c->id)
            ->set('amount', 100)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertEquals(900, (float) $a->fresh()->current_balance);
        $this->assertEquals(0, (float) $b->fresh()->current_balance);
        $this->assertEquals(100, (float) $c->fresh()->current_balance);
    }

    public function test_delete_reverts_balances_and_requires_permission(): void
    {
        [$a, $b, $item] = [$this->makeAccount(500), $this->makeAccount(0), $this->makeItem('مصروف')];
        $tx = app(TransactionService::class)->createExpense([
            'from_account_id' => $a->id, 'to_account_id' => $b->id, 'item_id' => $item->id,
            'amount' => 200, 'transaction_date' => '2026-01-01',
        ], 1);

        $this->actingAs($this->userWith(['finance-list']));
        Livewire::test(Index::class)->set('deleteId', $tx->id)->call('delete')->assertForbidden();
        $this->assertNotSoftDeleted($tx);

        $this->actingAs($this->userWith(['finance-list', 'finance-delete']));
        Livewire::test(Index::class)->set('deleteId', $tx->id)->call('delete');

        $this->assertSoftDeleted($tx);
        $this->assertEquals(500, (float) $a->fresh()->current_balance);
        $this->assertEquals(0, (float) $b->fresh()->current_balance);
    }

    public function test_new_account_starts_with_opening_balance_and_edit_shifts_current(): void
    {
        $this->actingAs($this->userWith(['finance-list', 'finance-create', 'finance-edit']));

        Livewire::test(AccountsManage::class)
            ->set('name', 'Main Bank')->set('type', 'instapay')->set('opening_balance', 1000)
            ->call('save')->assertHasNoErrors();

        $acc = Account::firstWhere('name', 'Main Bank');
        $this->assertEquals(1000, (float) $acc->current_balance);

        Livewire::test(AccountsManage::class)->call('edit', $acc->id)->set('opening_balance', 1500)->call('save');
        $this->assertEquals(1500, (float) $acc->fresh()->current_balance);
    }

    public function test_account_with_transactions_cannot_be_deleted(): void
    {
        [$a, $b, $item] = [$this->makeAccount(500), $this->makeAccount(0), $this->makeItem('مصروف')];
        app(TransactionService::class)->createExpense([
            'from_account_id' => $a->id, 'to_account_id' => $b->id, 'item_id' => $item->id, 'amount' => 1, 'transaction_date' => '2026-01-01',
        ], 1);
        $this->actingAs($this->userWith(['finance-list', 'finance-delete']));

        Livewire::test(AccountsManage::class)->call('delete', $a->id);

        $this->assertModelExists($a);
    }

    public function test_transaction_pages_render(): void
    {
        [$a, $b, $item] = [$this->makeAccount(500), $this->makeAccount(0), $this->makeItem('مصروف')];
        $tx = app(TransactionService::class)->createExpense([
            'from_account_id' => $a->id, 'to_account_id' => $b->id, 'item_id' => $item->id, 'amount' => 5, 'transaction_date' => '2026-01-01',
        ], 1);
        $owner = $this->owner();

        $this->actingAs($owner)->get(route('finance.transactions.show', $tx))->assertOk();
        $this->actingAs($owner)->get(route('finance.transactions.edit', $tx))->assertOk();
        $this->actingAs($owner)->get(route('finance.accounts.edit', $a))->assertOk();
        $this->actingAs($owner)->get(route('finance.items.edit', $item))->assertOk();
        $this->actingAs($owner)->get(route('finance.index'))->assertOk();
    }
}
