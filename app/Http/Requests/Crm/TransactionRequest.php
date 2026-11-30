<?php

namespace App\Http\Requests\Crm;

use App\Models\Item;
use Illuminate\Validation\Rule;

class TransactionRequest extends CrmRequest
{
    public const CLIENT_COLLECTION = 'تحصيل من عميل';

    /** context: kind = expense|collection, collection_type */
    public static function ruleset(array $context = []): array
    {
        $kind  = $context['kind'] ?? 'expense';
        $types = $kind === 'expense' ? Item::EXPENSE_TYPES : Item::INCOME_TYPES;

        $rules = [
            'from_account_id'  => ['required', 'integer', 'exists:accounts,id', 'different:to_account_id'],
            'to_account_id'    => ['required', 'integer', 'exists:accounts,id', 'different:from_account_id'],
            'item_id'          => ['required', 'integer', Rule::exists('items', 'id')->whereIn('type', $types)],
            'amount'           => ['required', 'numeric', 'min:0.01', 'max:999999999999'],
            'transaction_date' => ['required', 'date'],
            'notes'            => ['nullable', 'string', 'max:500'],
        ];

        if ($kind === 'collection') {
            $rules['collection_type'] = ['required', 'string', 'max:100'];
            $rules['client_id'] = [
                ($context['collection_type'] ?? null) === self::CLIENT_COLLECTION ? 'required' : 'nullable',
                'integer', 'exists:clients,id',
            ];
        }

        return $rules;
    }

    public static function messageset(): array
    {
        return [
            'from_account_id.required'  => 'يجب اختيار الحساب المصدر',
            'from_account_id.exists'    => 'الحساب المصدر غير موجود',
            'from_account_id.different' => 'الحساب المصدر يجب أن يختلف عن الحساب المستفيد',
            'to_account_id.required'    => 'يجب اختيار الحساب المستفيد',
            'to_account_id.exists'      => 'الحساب المستفيد غير موجود',
            'to_account_id.different'   => 'الحساب المستفيد يجب أن يختلف عن الحساب المصدر',
            'item_id.required'          => 'يجب اختيار البند المالي',
            'item_id.exists'            => 'البند المحدد غير موجود أو لا يناسب نوع العملية',
            'amount.required'           => 'يجب إدخال مبلغ العملية',
            'amount.numeric'            => 'المبلغ يجب أن يكون رقمًا',
            'amount.min'                => 'المبلغ يجب أن يكون أكبر من صفر',
            'transaction_date.required' => 'يجب إدخال تاريخ العملية',
            'transaction_date.date'     => 'صيغة التاريخ غير صحيحة',
            'collection_type.required'  => 'يجب تحديد نوع التحصيل',
            'collection_type.max'       => 'نوع التحصيل يجب ألا يتجاوز 100 حرف',
            'client_id.required'        => 'يجب اختيار العميل عند تحديد "تحصيل من عميل"',
            'client_id.exists'          => 'العميل المحدد غير موجود',
            'notes.max'                 => 'الملاحظات يجب ألا تتجاوز 500 حرف',
        ];
    }
}
