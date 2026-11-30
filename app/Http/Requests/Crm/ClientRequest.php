<?php

namespace App\Http\Requests\Crm;

use App\Models\Client;
use Illuminate\Validation\Rule;

class ClientRequest extends CrmRequest
{
    /** context: id (ignore on unique), prefix (e.g. "clients.*."), strict (create form requires all) */
    public static function ruleset(array $context = []): array
    {
        $strict = $context['strict'] ?? false;
        $req    = $strict ? 'required' : 'nullable';
        $unique = Rule::unique('clients', 'email')->ignore($context['id'] ?? null);

        return static::prefixed($context['prefix'] ?? '', [
            'name'            => ['required', 'string', 'min:3', 'max:255'],
            'email'           => [$req, 'email', 'max:255', $unique],
            'phone'           => [$req, 'string', 'max:20'],
            'status'          => ['required', Rule::in(Client::STATUSES)],
            'address'         => [$req, 'string', 'max:255'],
            'country_id'      => [$req, 'integer', 'exists:countries,id'],
            'job'             => [$req, 'string', 'max:255'],
            'contact_name'    => [$req, 'string', 'max:255'],
            'contact_job'     => [$req, 'string', 'max:255'],
            'contact_phone'   => [$req, 'string', 'max:50'],
            'contact_email'   => [$req, 'email', 'max:255'],
            'is_primary'      => ['boolean'],
            'is_main_contact' => ['boolean'],
        ]);
    }

    public static function messageset(): array
    {
        $m = [
            'name.required'          => 'اسم العميل مطلوب',
            'name.min'               => 'اسم العميل يجب أن يكون 3 أحرف على الأقل',
            'email.required'         => 'البريد الإلكتروني مطلوب',
            'email.email'            => 'صيغة البريد غير صحيحة',
            'email.unique'           => 'هذا البريد مستخدم من قبل',
            'phone.required'         => 'رقم الهاتف مطلوب',
            'status.required'        => 'حالة العميل مطلوبة',
            'address.required'       => 'العنوان مطلوب',
            'country_id.required'    => 'يجب اختيار الدولة',
            'country_id.exists'      => 'الدولة غير صحيحة',
            'job.required'           => 'المسمى الوظيفي مطلوب',
            'contact_name.required'  => 'اسم جهة الاتصال مطلوب',
            'contact_job.required'   => 'وظيفة جهة الاتصال مطلوبة',
            'contact_phone.required' => 'هاتف جهة الاتصال مطلوب',
            'contact_email.required' => 'البريد الإلكتروني لجهة الاتصال مطلوب',
            'contact_email.email'    => 'صيغة البريد لجهة الاتصال غير صحيحة',
        ];

        // Also expose the messages for the multi-row create form ("clients.*.field").
        foreach ($m as $k => $v) {
            $m['clients.*.' . $k] = $v;
        }

        return $m;
    }
}
