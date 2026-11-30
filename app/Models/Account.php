<?php

namespace App\Models;

use App\Models\Concerns\FlushesLookupCache;
use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    use FlushesLookupCache;

    public const TYPES = ['bank', 'cash', 'wallet', 'investment', 'instapay'];

    protected $fillable = [
        'name',
        'account_number',
        'type',
        'opening_balance',
        'current_balance',
        'bank',
        'is_main',
        'status',
        'notes',
    ];

    protected $casts = [
        'opening_balance' => 'decimal:2',
        'current_balance' => 'decimal:2',
        'is_main'         => 'boolean',
        'status'          => 'boolean',
    ];

    public function outgoingTransactions()
    {
        return $this->hasMany(Transaction::class, 'from_account_id');
    }

    public function incomingTransactions()
    {
        return $this->hasMany(Transaction::class, 'to_account_id');
    }
}
