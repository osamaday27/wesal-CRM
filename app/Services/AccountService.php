<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Account;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

/**
 * Owns every mutation of account balances. All balance changes run inside a
 * DB transaction with pessimistic row locks so concurrent postings cannot
 * produce lost updates.
 */
class AccountService
{
    public function create(array $data): Account
    {
        return DB::transaction(function () use ($data) {
            $data = $this->only($data);
            $data['current_balance'] = $data['opening_balance'] ?? 0;
            $account = Account::create($data);
            $this->enforceSingleMain($account);

            return $account;
        });
    }

    /** Changing the opening balance shifts the current balance by the same delta. */
    public function update(Account $account, array $data): Account
    {
        return DB::transaction(function () use ($account, $data) {
            $account = Account::query()->lockForUpdate()->findOrFail($account->id);
            $data    = $this->only($data);

            if (array_key_exists('opening_balance', $data)) {
                $delta = round((float) $data['opening_balance'] - (float) $account->opening_balance, 2);
                $account->current_balance = round((float) $account->current_balance + $delta, 2);
            }

            $account->fill($data)->save();
            $this->enforceSingleMain($account);

            return $account;
        });
    }

    public function delete(Account $account): void
    {
        $inUse = Transaction::withTrashed()
            ->where(fn ($q) => $q->where('from_account_id', $account->id)->orWhere('to_account_id', $account->id))
            ->exists();

        if ($inUse) {
            throw new BusinessRuleException('لا يمكن حذف حساب له حركات مالية.');
        }

        $account->delete();
    }

    public function addIncome(int $accountId, float $amount): Account
    {
        return DB::transaction(function () use ($accountId, $amount) {
            $account = Account::query()->lockForUpdate()->findOrFail($accountId);
            $account->current_balance = round((float) $account->current_balance + $amount, 2);
            $account->save();

            return $account;
        });
    }

    public function addExpense(int $accountId, float $amount, bool $allowNegative = false): Account
    {
        return DB::transaction(function () use ($accountId, $amount, $allowNegative) {
            $account = Account::query()->lockForUpdate()->findOrFail($accountId);

            if (! $allowNegative && (float) $account->current_balance < $amount) {
                throw new BusinessRuleException("الرصيد غير كافٍ في الحساب ({$account->name}) لإجراء هذه العملية.", 'amount');
            }

            $account->current_balance = round((float) $account->current_balance - $amount, 2);
            $account->save();

            return $account;
        });
    }

    /** Moves money from one account to another (both legs in one transaction). */
    public function transfer(?int $fromId, ?int $toId, float $amount, bool $allowNegative = false): void
    {
        DB::transaction(function () use ($fromId, $toId, $amount, $allowNegative) {
            // Lock in a stable order to avoid deadlocks between concurrent transfers.
            $ids = array_values(array_filter([$fromId, $toId]));
            sort($ids);
            Account::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();

            if ($fromId) {
                $this->addExpense($fromId, $amount, $allowNegative);
            }
            if ($toId) {
                $this->addIncome($toId, $amount);
            }
        });
    }

    public function applyTransaction(Transaction $tx): void
    {
        $this->transfer($tx->from_account_id, $tx->to_account_id, (float) $tx->amount);
    }

    /** Reverses a posted transaction's effect (used on edit/delete). */
    public function revertTransaction(Transaction $tx): void
    {
        $this->transfer($tx->to_account_id, $tx->from_account_id, (float) $tx->amount, allowNegative: true);
    }

    private function enforceSingleMain(Account $account): void
    {
        if ($account->is_main) {
            Account::query()->whereKeyNot($account->id)->where('is_main', true)->update(['is_main' => false]);
        }
    }

    private function only(array $data): array
    {
        return array_intersect_key($data, array_flip([
            'name', 'account_number', 'type', 'opening_balance', 'bank', 'is_main', 'status', 'notes',
        ]));
    }
}
