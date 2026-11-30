<?php

namespace App\Http\Requests\Crm;

use App\Models\Project;
use Illuminate\Validation\Rule;

class ProjectRequest extends CrmRequest
{
    public static function ruleset(array $context = []): array
    {
        $strict = $context['strict'] ?? false;
        $req    = $strict ? 'required' : 'nullable';

        return [
            'name'             => ['required', 'string', 'min:3', 'max:255'],
            'description'      => [$req, 'string', 'min:5', 'max:1000'],
            'details'          => [$req, 'string', 'min:5'],
            'status'           => ['required', Rule::in(Project::STATUSES)],
            'country_id'       => [$req, 'integer', 'exists:countries,id'],
            'client_id'        => [$req, 'integer', 'exists:clients,id'],
            'project_type'     => ['required', Rule::in(Project::TYPES)],
            'programming_type' => ['nullable', Rule::in(Project::PROGRAMMING_TYPES)],
            'phase'            => ['nullable', Rule::in(Project::PHASES)],
            'start_date'       => [$req, 'date'],
            'end_date'         => [$req, 'date', 'after_or_equal:start_date'],
            'priority'         => [$req, Rule::in(Project::PRIORITIES)],
        ];
    }

    public static function messageset(): array
    {
        return [
            'name.required'           => 'اسم المشروع مطلوب',
            'name.min'                => 'اسم المشروع يجب أن يكون 3 أحرف على الأقل',
            'name.max'                => 'اسم المشروع لا يجب أن يتجاوز 255 حرف',
            'description.required'    => 'الوصف مطلوب',
            'description.min'         => 'الوصف يجب أن يكون 5 أحرف على الأقل',
            'description.max'         => 'الوصف لا يجب أن يتجاوز 1000 حرف',
            'details.required'        => 'تفاصيل المشروع مطلوبة',
            'details.min'             => 'تفاصيل المشروع يجب أن تحتوي على 5 أحرف على الأقل',
            'status.required'         => 'حالة المشروع مطلوبة',
            'status.in'               => 'حالة المشروع غير صحيحة',
            'country_id.required'     => 'يجب اختيار الدولة',
            'country_id.exists'       => 'الدولة غير موجودة',
            'client_id.required'      => 'يجب اختيار العميل',
            'client_id.exists'        => 'العميل غير موجود',
            'project_type.required'   => 'يجب اختيار نوع المشروع',
            'project_type.in'         => 'نوع المشروع غير صحيح',
            'programming_type.in'     => 'نوع البرمجة غير صحيح',
            'phase.in'                => 'المرحلة غير صحيحة',
            'start_date.required'     => 'تاريخ البداية مطلوب',
            'start_date.date'         => 'تاريخ البداية غير صحيح',
            'end_date.required'       => 'تاريخ النهاية مطلوب',
            'end_date.date'           => 'تاريخ النهاية غير صحيح',
            'end_date.after_or_equal' => 'تاريخ النهاية يجب أن يكون بعد أو يساوي تاريخ البداية',
            'priority.required'       => 'الأولوية مطلوبة',
            'priority.in'             => 'الأولوية غير صحيحة',
        ];
    }
}
