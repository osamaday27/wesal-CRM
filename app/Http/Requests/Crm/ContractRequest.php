<?php

namespace App\Http\Requests\Crm;

use App\Models\Contract;
use App\Models\ContractPayment;
use Illuminate\Validation\Rule;

class ContractRequest extends CrmRequest
{
    public static function ruleset(array $context = []): array
    {
        return [
            'client_id'               => ['required', 'integer', 'exists:clients,id'],
            'project_id'              => ['nullable', 'integer', 'exists:projects,id'],
            'offer_id'                => ['nullable', 'integer', 'exists:offers,id'],
            'type'                    => ['required', Rule::in(array_keys(Contract::TYPES))],
            'start_date'              => ['required', 'date'],
            'end_date'                => ['required', 'date', 'after_or_equal:start_date'],
            'amount'                  => ['required', 'numeric', 'min:1', 'max:9999999999'],
            'include_tax'             => ['boolean'],
            'contract_file'           => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,png,jpg,jpeg'],
            'status'                  => ['required', Rule::in(Contract::STATUSES)],
            'items'                   => ['array'],
            'items.*.title'           => ['required_with:items.*.body', 'nullable', 'string', 'max:255'],
            'items.*.body'            => ['nullable', 'string'],
            'payments'                => ['array'],
            'payments.*.payment_type' => ['required', Rule::in(['milestone', 'monthly'])],
            'payments.*.title'        => ['nullable', 'string', 'max:255'],
            'payments.*.stage'        => ['nullable', Rule::in(array_keys(ContractPayment::STAGES))],
            'payments.*.condition'    => ['required', Rule::in(['date', 'stage'])],
            'payments.*.due_date'     => ['nullable', 'date', 'after_or_equal:start_date'],
            'payments.*.amount'       => ['required', 'numeric', 'min:1'],
            'payments.*.include_tax'  => ['boolean'],
            'payments.*.is_paid'      => ['boolean'],
            'payments.*.notes'        => ['nullable', 'string', 'max:1000'],
        ];
    }

    public static function messageset(): array
    {
        return [
            'client_id.required'                 => 'اختَر العميل.',
            'type.required'                      => 'اختَر نوع العقد.',
            'amount.required'                    => 'أدخل إجمالي العقد.',
            'amount.min'                         => 'قيمة العقد يجب أن تكون أكبر من صفر.',
            'end_date.after_or_equal'            => 'تاريخ النهاية يجب أن يكون بعد أو يساوي تاريخ البداية.',
            'contract_file.mimes'                => 'الملف يجب أن يكون بصيغة PDF أو Word أو صورة.',
            'contract_file.max'                  => 'الملف لا يجب أن يتجاوز 10 ميجا.',
            'items.*.title.required_with'        => 'عنوان البند مطلوب إذا كان فيه تفاصيل.',
            'payments.*.payment_type.required'   => 'حدد نوع الدفعة.',
            'payments.*.amount.required'         => 'أدخل قيمة الدفعة.',
            'payments.*.amount.min'              => 'قيمة الدفعة يجب أن تكون أكبر من صفر.',
            'payments.*.due_date.after_or_equal' => 'تاريخ استحقاق الدفعة لا يمكن أن يكون قبل بداية العقد.',
        ];
    }
}
