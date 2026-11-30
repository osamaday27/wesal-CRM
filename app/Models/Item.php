<?php

namespace App\Models;

use App\Models\Concerns\FlushesLookupCache;
use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    use FlushesLookupCache;

    public const EXPENSE_TYPES = ['مصروف', 'expense', 'expenses'];
    public const INCOME_TYPES  = ['إيراد', 'دخل', 'income', 'receipt'];

    protected $fillable = ['name', 'type', 'status'];

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }
}
