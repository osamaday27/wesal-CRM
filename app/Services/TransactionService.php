<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class TransactionService
{
    public function __construct(private AccountService $accounts)
    {
    }

    public function createExpense(array $data, int $userId): Transaction
    {
        return $this->post(Transaction::TYPE_EXPENSE, $data, $userId);
    }

    public function createCollection(array $data, int $userId): Transaction
    {
        return $this->post(Transaction::TYPE_COLLECTION, $data, $userId);
    }

    /** Reverts the old balance effect, updates, then applies the new effect atomically. */
    public function update(Transaction $tx, array $data): Transaction
    {
        return DB::transaction(function () use ($tx, $data) {
            $tx = Transaction::query()->lockForUpdate()->findOrFail($tx->id);

            $this->accounts->revertTransaction($tx);

            $tx->fill(array_intersect_key($data, array_flip([
                'amount', 'transaction_date', 'from_account_id', 'to_account_id', 'item_id', 'collection_type', 'notes', 'client_id',
            ])))->save();

            $this->accounts->applyTransaction($tx);

            return $tx;
        });
    }

    public function delete(Transaction $tx): void
    {
        DB::transaction(function () use ($tx) {
            $tx = Transaction::query()->lockForUpdate()->findOrFail($tx->id);
            $this->accounts->revertTransaction($tx);
            $tx->delete();
        });
    }

    private function post(string $type, array $data, int $userId): Transaction
    {
        return DB::transaction(function () use ($type, $data, $userId) {
            $tx = Transaction::create([
                'type'             => $type,
                'from_account_id'  => $data['from_account_id'],
                'to_account_id'    => $data['to_account_id'],
                'item_id'          => $data['item_id'],
                'amount'           => $data['amount'],
                'transaction_date' => $data['transaction_date'],
                'collection_type'  => $type === Transaction::TYPE_COLLECTION ? ($data['collection_type'] ?? null) : null,
                'client_id'        => $type === Transaction::TYPE_COLLECTION ? ($data['client_id'] ?? null) : null,
                'notes'            => $data['notes'] ?? null,
                'user_add'         => (string) $userId,
            ]);

            $this->accounts->applyTransaction($tx);

            return $tx;
        });
    }
}
