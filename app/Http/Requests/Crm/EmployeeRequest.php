<?php

namespace App\Http\Requests\Crm;

use Illuminate\Validation\Rule;

class EmployeeRequest extends CrmRequest
{
    /** context: id (for unique ignore), strict (create form) */
    public static function ruleset(array $context = []): array
    {
        $id     = $context['id'] ?? null;
        $strict = $context['strict'] ?? false;
        $req    = $strict ? 'required' : 'nullable';

        return [
            'full_name'         => ['required', 'string', 'min:3', 'max:255'],
            'employee_code'     => ['required', 'string', 'min:2', 'max:50', Rule::unique('employees', 'employee_code')->ignore($id)],
            'email'             => ['required', 'email', 'max:255', Rule::unique('employees', 'email')->ignore($id)],
            'phone'             => [$req, 'string', 'min:8', 'max:20'],
            'job_title'         => ['required', 'string', 'min:2', 'max:255'],
            'department'        => [$req, 'string', 'min:2', 'max:255'],
            'employment_status' => ['required', Rule::in(['دائم', 'متعاقد', 'تحت التدريب'])],
            'employment_type'   => ['required', Rule::in(['دوام كامل', 'دوام جزئي'])],
            'salary'            => [$req, 'numeric', 'min:0', 'max:99999999'],
            'hiring_date'       => [$req, 'date'],
            'birth_date'        => [$req, 'date', 'before:today'],
            'gender'            => ['required', Rule::in(['ذكر', 'أنثى'])],
            'address'           => [$req, 'string', 'min:5', 'max:255'],
            'notes'             => ['nullable', 'string', 'max:500'],
            'status'            => ['required', Rule::in(['مفعل', 'غير مفعل'])],
        ];
    }

    public static function messageset(): array
    {
        return [
            'full_name.required'         => 'الاسم الكامل مطلوب.',
            'full_name.min'              => 'الاسم يجب أن يكون 3 أحرف على الأقل.',
            'employee_code.required'     => 'كود الموظف مطلوب.',
            'employee_code.unique'       => 'هذا الكود مستخدم بالفعل.',
            'email.required'             => 'البريد الإلكتروني مطلوب.',
            'email.email'                => 'صيغة البريد الإلكتروني غير صحيحة.',
            'email.unique'               => 'هذا البريد مستخدم بالفعل.',
            'phone.required'             => 'رقم الهاتف مطلوب.',
            'phone.min'                  => 'رقم الهاتف يجب أن يكون 8 أرقام على الأقل.',
            'job_title.required'         => 'المسمى الوظيفي مطلوب.',
            'department.required'        => 'القسم مطلوب.',
            'employment_status.required' => 'حالة التوظيف مطلوبة.',
            'employment_status.in'       => 'حالة التوظيف غير صحيحة.',
            'employment_type.required'   => 'نوع التوظيف مطلوب.',
            'employment_type.in'         => 'نوع التوظيف غير صحيح.',
            'salary.required'            => 'الراتب مطلوب.',
            'salary.numeric'             => 'الراتب يجب أن يكون رقم.',
            'hiring_date.required'       => 'تاريخ التعيين مطلوب.',
            'birth_date.required'        => 'تاريخ الميلاد مطلوب.',
            'birth_date.before'          => 'تاريخ الميلاد يجب أن يكون قبل اليوم.',
            'gender.required'            => 'النوع مطلوب.',
            'gender.in'                  => 'النوع يجب أن يكون ذكر أو أنثى.',
            'address.required'           => 'العنوان مطلوب.',
            'notes.max'                  => 'الملاحظات يجب ألا تتجاوز 500 حرف.',
            'status.required'            => 'حالة الحساب مطلوبة.',
            'status.in'                  => 'حالة الحساب غير صحيحة.',
        ];
    }
}
