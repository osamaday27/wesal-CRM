<?php

namespace App\Http\Requests\Crm;

use App\Models\Shift;
use Illuminate\Validation\Rule;

class ShiftRequest extends CrmRequest
{
    public static function ruleset(array $context = []): array
    {
        return [
            'name'            => ['required', 'string', 'max:255'],
            'days'            => ['required', 'array', 'min:1'],
            'days.*'          => [Rule::in(Shift::DAYS)],
            'start_time'      => ['required', 'date_format:H:i'],
            'end_time'        => ['required', 'date_format:H:i'],
            'leave_allowance' => ['required', 'integer', 'min:0', 'max:365'],
            'employee_ids'    => ['array'],
            'employee_ids.*'  => ['integer', 'exists:employees,id'],
        ];
    }

    public static function messageset(): array
    {
        return [
            'name.required'            => 'اسم الشيفت مطلوب',
            'days.required'            => 'اختر يومًا واحدًا على الأقل',
            'days.*.in'                => 'يوم غير صالح',
            'start_time.required'      => 'وقت البداية مطلوب',
            'start_time.date_format'   => 'صيغة وقت البداية يجب أن تكون على هيئة HH:MM مثل 08:30',
            'end_time.required'        => 'وقت النهاية مطلوب',
            'end_time.date_format'     => 'صيغة وقت النهاية يجب أن تكون على هيئة HH:MM مثل 16:30',
            'leave_allowance.required' => 'مدة الإجازة مطلوبة',
        ];
    }
}
