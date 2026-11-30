<?php

return [
    'module'          => 'الإجازات',
    'module_hint'     => 'تقديم طلبات الإجازة ومتابعتها وإدارة أرصدة الموظفين من مكان واحد',
    'tab_requests'    => 'طلبات الإجازة',
    'tab_apply'       => 'تقديم طلب',
    'tab_balances'    => 'أرصدة الإجازات',

    // Types & statuses
    'types' => [
        'annual' => 'سنوية', 'casual' => 'عارضة', 'sick' => 'مرضية', 'unpaid' => 'بدون أجر', 'other' => 'أخرى',
    ],
    'type_hints' => [
        'annual' => 'تُخصم من الرصيد السنوي', 'casual' => 'تُخصم من رصيد العارضة', 'sick' => 'لا تُخصم من الرصيد',
        'unpaid' => 'لا تُخصم من الرصيد', 'other' => 'لا تُخصم من الرصيد',
    ],
    'statuses' => [
        'pending' => 'قيد المراجعة', 'approved' => 'معتمدة', 'rejected' => 'مرفوضة', 'cancelled' => 'ملغاة',
    ],

    // Stats
    'pending'         => 'قيد المراجعة',
    'approved'        => 'معتمدة',
    'rejected'        => 'مرفوضة',
    'total'           => 'إجمالي الطلبات',
    'my_balance'      => 'رصيدي لهذا العام',
    'annual_left'     => 'سنوي متبقٍ',
    'casual_left'     => 'عارضة متبقية',
    'remaining'       => 'المتبقي',
    'used'            => 'المستخدم',
    'allowed'         => 'الإجمالي',

    // Form
    'new_request'     => 'طلب إجازة جديد',
    'edit_request'    => 'تعديل طلب الإجازة',
    'employee'        => 'الموظف',
    'select_employee' => 'اختر الموظف',
    'shift'           => 'الوردية',
    'select_shift'    => 'الوردية الافتراضية للموظف',
    'leave_type'      => 'نوع الإجازة',
    'from'            => 'من تاريخ',
    'to'              => 'إلى تاريخ',
    'reason'          => 'السبب / ملاحظات',
    'reason_ph'       => 'اكتب سببًا مختصرًا للإجازة (اختياري)',
    'status'          => 'الحالة',
    'hr_status_hint'  => 'يمكنك اعتماد الإجازة مباشرة عند التسجيل',
    'days_requested'  => 'عدد الأيام المطلوبة',
    'day'             => 'يوم',
    'days'            => 'أيام',
    'after_request'   => 'الرصيد بعد الطلب',
    'no_balance'      => 'لا يوجد رصيد مسجل لهذا الموظف في سنة الطلب',
    'submit'          => 'إرسال الطلب',
    'save'            => 'حفظ',
    'reset'           => 'تفريغ',
    'new'             => 'طلب جديد',
    'summary'         => 'ملخص الطلب',

    // List
    'search_ph'       => 'ابحث باسم الموظف...',
    'all_statuses'    => 'كل الحالات',
    'all_types'       => 'كل الأنواع',
    'period'          => 'الفترة',
    'actions'         => 'إجراءات',
    'approve'         => 'اعتماد',
    'reject'          => 'رفض',
    'cancel'          => 'إلغاء الطلب',
    'edit'            => 'تعديل',
    'delete'          => 'حذف',
    'empty'           => 'لا توجد طلبات إجازة مطابقة',
    'confirm_cancel'  => 'هل تريد إلغاء هذا الطلب؟',
    'confirm_reject'  => 'هل تريد رفض هذا الطلب؟',
    'confirm_delete'  => 'هل تريد حذف هذا الرصيد؟',

    // Balances
    'balance_form'    => 'إضافة / تعديل رصيد',
    'edit_balance'    => 'تعديل الرصيد',
    'year'            => 'السنة',
    'total_days'      => 'إجمالي الأيام',
    'used_days'       => 'الأيام المستخدمة',
    'remaining_days'  => 'الأيام المتبقية',
    'annual_days'     => 'رصيد السنوي',
    'casual_days'     => 'رصيد العارضة',
    'balances_list'   => 'أرصدة الموظفين',
    'per_page'        => 'لكل صفحة',
    'usage'           => 'نسبة الاستهلاك',
    'no_balances'     => 'لا توجد أرصدة مسجلة',

    // Flash
    'saved'           => 'تم حفظ طلب الإجازة بنجاح',
    'status_updated'  => 'تم تحديث حالة الإجازة',
    'cancelled'       => 'تم إلغاء طلب الإجازة',
    'balance_saved'   => 'تم حفظ رصيد الإجازات',
    'balance_deleted' => 'تم حذف الرصيد',
];
