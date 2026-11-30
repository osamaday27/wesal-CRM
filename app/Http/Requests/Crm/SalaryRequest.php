<?php

namespace App\Http\Requests\Crm;

use Illuminate\Validation\Rule;

class SalaryRequest extends CrmRequest
{
    public static function ruleset(array $context = []): array
    {
        return [
            'employee_id'  => ['required', 'integer', 'exists:employees,id'],
            'month'        => ['required', 'date_format:Y-m'],
            'basic_salary' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'allowances'   => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'deductions'   => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'status'       => ['required', Rule::in(['pending', 'paid'])],
            'notes'        => ['nullable', 'string', 'max:1000'],
        ];
    }

    public static function messageset(): array
    {
        return [
            'employee_id.required'  => 'يجب اختيار الموظف',
            'month.required'        => 'يجب إدخال الشهر',
            'month.date_format'     => 'صيغة الشهر يجب أن تكون YYYY-MM',
            'basic_salary.required' => 'يجب إدخال الراتب الأساسي',
        ];
    }
}
