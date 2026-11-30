<?php

namespace App\Http\Requests\Crm;

use App\Models\Offer;
use Illuminate\Validation\Rule;

class OfferRequest extends CrmRequest
{
    /** context: mode = create|update */
    public static function ruleset(array $context = []): array
    {
        $create = ($context['mode'] ?? 'create') === 'create';

        return [
            'client_id'   => ['required', 'integer', 'exists:clients,id'],
            'project_id'  => [$create ? 'required' : 'nullable', 'integer', 'exists:projects,id'],
            'start_date'  => ['required', 'date'],
            'end_date'    => ['required', 'date', 'after_or_equal:start_date'],
            'details'     => [$create ? 'required' : 'nullable', 'string', 'min:5', 'max:1000'],
            'amount'      => ['required', 'numeric', $create ? 'min:1' : 'min:0', 'max:999999999'],
            'include_tax' => ['boolean'],
            'description' => [$create ? 'required' : 'nullable', 'string', 'min:5', 'max:1000'],
            'status'      => ['required', Rule::in(Offer::STATUSES)],
            'attachment'  => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:4096'],
        ];
    }

    public static function statusRules(string $status): array
    {
        $rules = [
            'status'        => ['required', Rule::in(Offer::STATUSES)],
            'notes'         => ['nullable', 'string', 'max:2000'],
            'contract_date' => ['nullable', 'date'],
            'waiting_date'  => ['nullable', 'date'],
            'contract_file' => ['nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
            'close_reason'  => ['nullable', 'string', 'max:2000'],
            'reject_reason' => ['nullable', 'string', 'max:2000'],
            'confirm_close' => ['boolean'],
        ];

        switch ($status) {
            case Offer::STATUS_APPROVED:
                $rules['contract_date'] = ['required', 'date'];
                $rules['notes']         = ['required', 'string', 'min:3', 'max:2000'];
                break;
            case Offer::STATUS_REJECTED:
                $rules['reject_reason'] = ['required', 'string', 'min:3', 'max:2000'];
                break;
            case Offer::STATUS_PENDING:
                $rules['waiting_date'] = ['required', 'date'];
                break;
            case Offer::STATUS_SIGNED:
                $rules['contract_file'] = ['required', 'file', 'mimes:pdf,doc,docx', 'max:10240'];
                $rules['notes']         = ['required', 'string', 'min:3', 'max:2000'];
                break;
            case Offer::STATUS_CLOSED:
                $rules['close_reason']  = ['required', 'string', 'min:3', 'max:2000'];
                $rules['confirm_close'] = ['accepted'];
                break;
        }

        return $rules;
    }

    public static function followupRules(): array
    {
        return [
            'follow_up_date' => ['required', 'date'],
            'type'           => ['required', 'string', 'max:100'],
            'description'    => ['nullable', 'string', 'max:2000'],
        ];
    }

    public static function messageset(): array
    {
        return [
            'client_id.required'      => 'يجب اختيار العميل.',
            'client_id.exists'        => 'العميل غير موجود.',
            'project_id.required'     => 'يجب اختيار المشروع.',
            'project_id.exists'       => 'المشروع غير موجود.',
            'start_date.required'     => 'تاريخ بداية العرض مطلوب.',
            'start_date.date'         => 'صيغة تاريخ البداية غير صحيحة.',
            'end_date.required'       => 'تاريخ نهاية العرض مطلوب.',
            'end_date.date'           => 'صيغة تاريخ النهاية غير صحيحة.',
            'end_date.after_or_equal' => 'تاريخ النهاية يجب أن يكون بعد أو يساوي تاريخ البداية.',
            'details.required'        => 'تفاصيل العرض مطلوبة.',
            'details.min'             => 'تفاصيل العرض يجب أن تكون على الأقل 5 أحرف.',
            'details.max'             => 'تفاصيل العرض لا يجب أن تتجاوز 1000 حرف.',
            'amount.required'         => 'قيمة العرض مطلوبة.',
            'amount.numeric'          => 'قيمة العرض يجب أن تكون رقم.',
            'amount.min'              => 'قيمة العرض يجب أن تكون أكبر من الصفر.',
            'description.required'    => 'الوصف مطلوب.',
            'description.min'         => 'الوصف يجب أن يحتوي على 5 أحرف على الأقل.',
            'description.max'         => 'الوصف لا يجب أن يتجاوز 1000 حرف.',
            'status.required'         => 'حالة العرض مطلوبة.',
            'status.in'               => 'حالة العرض غير صحيحة.',
            'attachment.file'         => 'الملف المرفق يجب أن يكون ملف صحيح.',
            'attachment.mimes'        => 'صيغة الملف يجب أن تكون PDF أو DOC أو صورة.',
            'attachment.max'          => 'حجم الملف يجب ألا يتجاوز 4 ميجا.',
            'contract_date.required'  => 'تاريخ إرسال العقد مطلوب.',
            'contract_date.date'      => 'أدخل تاريخ صالح لإرسال العقد.',
            'waiting_date.required'   => 'تاريخ الانتظار مطلوب.',
            'waiting_date.date'       => 'أدخل تاريخ صالح للانتظار.',
            'contract_file.required'  => 'يجب رفع ملف العقد.',
            'contract_file.mimes'     => 'ملف العقد يجب أن يكون PDF أو Word.',
            'close_reason.required'   => 'سبب الإغلاق مطلوب.',
            'reject_reason.required'  => 'سبب الرفض مطلوب.',
            'notes.required'          => 'الملاحظات مطلوبة.',
            'notes.min'               => 'الملاحظات يجب ألا تقل عن 3 أحرف.',
            'confirm_close.accepted'  => 'يجب تأكيد إغلاق العرض.',
        ];
    }
}
