<?php

namespace App\Http\Requests\Crm;

use App\Models\Leave;
use Illuminate\Validation\Rule;

class LeaveRequest extends CrmRequest
{
    /** context: prefix ("leave_" for the balances screen), with_status */
    public static function ruleset(array $context = []): array
    {
        $p = $context['prefix'] ?? '';

        $rules = [
            'leave_type'          => ['required', Rule::in(Leave::TYPES)],
            "{$p}start_date"      => ['required', 'date'],
            "{$p}end_date"        => ['required', 'date', "after_or_equal:{$p}start_date"],
            ($p ? 'leave_reason' : 'reason') => ['nullable', 'string', 'max:255'],
            'leave_employee_id'   => [($context['employee_required'] ?? false) ? 'required' : 'nullable', 'integer', 'exists:employees,id'],
            'leave_shift_id'      => ['nullable', 'integer', 'exists:shifts,id'],
        ];

        if ($context['with_status'] ?? false) {
            $rules['leave_status'] = ['required', Rule::in(Leave::STATUSES)];
        }

        return $rules;
    }

    public static function messageset(): array
    {
        return [
            'leave_type.required'            => 'نوع الإجازة مطلوب',
            'start_date.required'            => 'تاريخ البداية مطلوب',
            'end_date.required'              => 'تاريخ النهاية مطلوب',
            'end_date.after_or_equal'        => 'تاريخ النهاية يجب أن يكون مساويًا أو بعد تاريخ البداية',
            'leave_start_date.required'      => 'يجب إدخال تاريخ بداية الإجازة.',
            'leave_end_date.required'        => 'يجب إدخال تاريخ نهاية الإجازة.',
            'leave_end_date.after_or_equal'  => 'تاريخ نهاية الإجازة يجب أن يكون بعد أو يساوي البداية.',
            'leave_employee_id.required'     => 'يجب اختيار الموظف للإجازة.',
            'leave_employee_id.exists'       => 'الموظف المحدد غير صحيح.',
            'leave_status.required'          => 'يجب اختيار حالة الإجازة.',
            'leave_reason.max'               => 'سبب الإجازة يجب ألا يتجاوز 255 حرف.',
        ];
    }
}
