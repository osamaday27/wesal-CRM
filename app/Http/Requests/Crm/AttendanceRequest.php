<?php

namespace App\Http\Requests\Crm;

class AttendanceRequest extends CrmRequest
{
    public static function ruleset(array $context = []): array
    {
        return [
            'employee_id' => ['required', 'integer', 'exists:employees,id'],
            'check_in'    => ['required', 'date_format:H:i'],
            'check_out'   => ['nullable', 'date_format:H:i', 'after:check_in'],
            'date'        => ['required', 'date', 'before_or_equal:today'],
        ];
    }

    public static function messageset(): array
    {
        return [
            'employee_id.required'  => 'يجب اختيار الموظف',
            'employee_id.exists'    => 'الموظف غير موجود',
            'check_in.required'     => 'وقت الحضور مطلوب',
            'check_in.date_format'  => 'صيغة وقت الحضور غير صحيحة (HH:MM)',
            'check_out.after'       => 'وقت الانصراف يجب أن يكون بعد وقت الحضور',
            'check_out.date_format' => 'صيغة وقت الانصراف غير صحيحة (HH:MM)',
            'date.required'         => 'التاريخ مطلوب',
            'date.date'             => 'صيغة التاريخ غير صحيحة',
        ];
    }
}
