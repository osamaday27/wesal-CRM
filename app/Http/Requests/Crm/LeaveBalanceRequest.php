<?php

namespace App\Http\Requests\Crm;

class LeaveBalanceRequest extends CrmRequest
{
    public static function ruleset(array $context = []): array
    {
        return [
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'year'        => ['required', 'integer', 'min:2000', 'max:2100'],
            'total_days'  => ['required', 'integer', 'min:1', 'max:365'],
            'used_days'   => ['required', 'integer', 'min:0', 'lte:total_days'],
            'annual_days' => ['required', 'integer', 'min:0', 'lte:total_days'],
            'casual_days' => ['required', 'integer', 'min:0', 'lte:total_days'],
            'shift_id'    => ['nullable', 'integer', 'exists:shifts,id'],
        ];
    }

    public static function messageset(): array
    {
        return [
            'employee_id.required' => 'يجب اختيار الموظف.',
            'employee_id.exists'   => 'الموظف المحدد غير موجود.',
            'year.required'        => 'يجب إدخال السنة.',
            'year.integer'         => 'السنة يجب أن تكون رقمًا صحيحًا.',
            'total_days.required'  => 'يجب إدخال إجمالي أيام الإجازات.',
            'total_days.min'       => 'إجمالي الأيام يجب أن يكون على الأقل يوم واحد.',
            'used_days.required'   => 'يجب إدخال عدد الأيام المستخدمة.',
            'used_days.lte'        => 'الأيام المستخدمة لا يمكن أن تتجاوز الإجمالي.',
            'annual_days.required' => 'يجب إدخال عدد أيام الإجازة السنوية.',
            'casual_days.required' => 'يجب إدخال عدد أيام الإجازة العارضة.',
            'shift_id.exists'      => 'الشيفت المحدد غير صحيح.',
        ];
    }
}
