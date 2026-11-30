<?php

namespace App\Models;

use App\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaction extends Model
{
    use HasFactory, SoftDeletes;

    public const TYPE_EXPENSE    = 'مصروفات';
    public const TYPE_COLLECTION = 'تحصيل';

    protected $fillable = [
        'amount',
        'type',
        'transaction_date',
        'from_account_id',
        'to_account_id',
        'item_id',
        'collection_type',
        'client_id',
        'notes',
        'user_add',
    ];

    protected $casts = [
        'amount'           => 'decimal:2',
        'transaction_date' => 'date',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function fromAccount()
    {
        return $this->belongsTo(Account::class, 'from_account_id');
    }

    public function toAccount()
    {
        return $this->belongsTo(Account::class, 'to_account_id');
    }

    public function addedBy()
    {
        return $this->belongsTo(User::class, 'user_add')->withDefault();
    }

    /** Alias used by older views. */
    public function userAdd()
    {
        return $this->addedBy();
    }

    public function isExpense(): bool
    {
        return $this->type === self::TYPE_EXPENSE;
    }
}
