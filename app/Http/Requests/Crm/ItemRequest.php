<?php

namespace App\Http\Requests\Crm;

use App\Models\Item;
use Illuminate\Validation\Rule;

class ItemRequest extends CrmRequest
{
    public static function ruleset(array $context = []): array
    {
        return [
            'name'   => ['required', 'string', 'min:2', 'max:150'],
            'type'   => ['required', Rule::in(array_merge(Item::EXPENSE_TYPES, Item::INCOME_TYPES))],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }

    public static function messageset(): array
    {
        return [
            'name.required'   => 'اسم البند مطلوب',
            'type.required'   => 'النوع مطلوب',
            'type.in'         => 'النوع يجب أن يكون مصروف أو إيراد',
            'status.required' => 'الحالة مطلوبة',
        ];
    }
}
