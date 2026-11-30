<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\area;
use App\Models\Attendance;
use App\Models\city;
use App\Models\Client;
use App\Models\Contract;
use App\Models\countries;
use App\Models\currencies;
use App\Models\Employee;
use App\Models\government;
use App\Models\Item;
use App\Models\LeaveBalance;
use App\Models\nationalities;
use App\Models\Offer;
use App\Models\Project;
use App\Models\Salary;
use App\Models\Shift;
use App\Services\ContractService;
use App\Services\DashboardService;
use App\Services\LeaveService;
use App\Services\LookupService;
use App\Services\OfferService;
use App\Services\TransactionService;
use App\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Role;

/**
 * Arabic demo data: 10 records per module, dated relative to today.
 * Run: php artisan db:seed --class=DemoDataSeeder   (safe to re-run; it skips if already seeded)
 */
class DemoDataSeeder extends Seeder
{
    private const MARKER = '@demo.wesal.com';

    public function run(): void
    {
        if (Client::where('email', 'like', '%' . self::MARKER)->exists()) {
            $this->command?->info('Demo data already present — skipped.');

            return;
        }

        Model::unguarded(function () {
            DB::transaction(function () {
                $owner = (Role::where('name', 'owner')->exists() ? User::role('owner')->first() : null) ?? User::first();
                $uid   = (string) ($owner?->id ?? 1);

                [$egypt, $countries] = $this->locations($uid);
                $this->currenciesAndNationalities($countries, $uid);
                $clients   = $this->clients($egypt);
                $projects  = $this->projects($clients, $egypt);
                $offers    = $this->offers($clients, $projects, $owner);
                $this->contracts($clients, $projects, $offers);
                [$accounts, $expenseItems, $incomeItems] = $this->financeSetup();
                $this->transactions($accounts, $expenseItems, $incomeItems, $clients, (int) $uid);
                $employees = $this->hr();
                $this->users($employees);
            });
        });

        app(LookupService::class)->flush();
        app(DashboardService::class)->flush();
        cache()->forget('settings.hub.counts');

        $this->command?->info('Wesal demo data created (10 records per module).');
    }

    private function locations(string $uid): array
    {
        $names = [
            ['مصر', 'Egypt'], ['السعودية', 'Saudi Arabia'], ['الإمارات', 'UAE'], ['الكويت', 'Kuwait'], ['قطر', 'Qatar'],
            ['البحرين', 'Bahrain'], ['سلطنة عمان', 'Oman'], ['الأردن', 'Jordan'], ['المغرب', 'Morocco'], ['تونس', 'Tunisia'],
        ];
        $countries = collect($names)->map(fn ($n) => countries::create(['name' => ['ar' => $n[0], 'en' => $n[1]], 'user_add' => $uid]));
        $egypt     = $countries->first();

        $govs = [
            ['القاهرة', 'Cairo'], ['الجيزة', 'Giza'], ['الإسكندرية', 'Alexandria'], ['الدقهلية', 'Dakahlia'], ['الشرقية', 'Sharqia'],
            ['القليوبية', 'Qalyubia'], ['المنوفية', 'Monufia'], ['الغربية', 'Gharbia'], ['أسيوط', 'Assiut'], ['أسوان', 'Aswan'],
        ];
        $governments = collect($govs)->map(fn ($g) => government::create([
            'name' => ['ar' => $g[0], 'en' => $g[1]], 'id_country' => $egypt->id, 'user_add' => $uid,
        ]));

        $cityNames = [
            ['مدينة نصر', 'Nasr City', 0], ['المعادي', 'Maadi', 0], ['الدقي', 'Dokki', 1], ['الشيخ زايد', 'Sheikh Zayed', 1], ['سموحة', 'Smouha', 2],
            ['المنصورة', 'Mansoura', 3], ['الزقازيق', 'Zagazig', 4], ['بنها', 'Banha', 5], ['شبين الكوم', 'Shebin El Kom', 6], ['طنطا', 'Tanta', 7],
        ];
        $cities = collect($cityNames)->map(fn ($c) => city::create([
            'name' => ['ar' => $c[0], 'en' => $c[1]], 'id_country' => $egypt->id, 'id_government' => $governments[$c[2]]->id, 'user_add' => $uid,
        ]));

        $areaNames = ['الحي السابع', 'زهراء المعادي', 'ميدان المساحة', 'الحي المتميز', 'شارع فوزي معاذ', 'حي الجامعة', 'القومية', 'الفلل', 'شارع الجمهورية', 'شارع البحر'];
        foreach ($areaNames as $i => $a) {
            $city = $cities[$i];
            area::create([
                'name' => ['ar' => $a, 'en' => 'Area ' . ($i + 1)], 'id_country' => $egypt->id,
                'id_government' => $city->id_government, 'id_city' => $city->id, 'user_add' => $uid,
            ]);
        }

        return [$egypt, $countries];
    }

    private function currenciesAndNationalities($countries, string $uid): void
    {
        if (! Schema::hasTable('currencies_settings') || ! Schema::hasTable('nationalities_settings')) {
            return;
        }

        $cur = [['جنيه مصري', 'Egyptian Pound'], ['ريال سعودي', 'Saudi Riyal'], ['درهم إماراتي', 'UAE Dirham'], ['دينار كويتي', 'Kuwaiti Dinar'],
            ['ريال قطري', 'Qatari Riyal'], ['دينار بحريني', 'Bahraini Dinar'], ['ريال عماني', 'Omani Rial'], ['دينار أردني', 'Jordanian Dinar'],
            ['درهم مغربي', 'Moroccan Dirham'], ['دينار تونسي', 'Tunisian Dinar']];
        $nat = [['مصري', 'Egyptian'], ['سعودي', 'Saudi'], ['إماراتي', 'Emirati'], ['كويتي', 'Kuwaiti'], ['قطري', 'Qatari'],
            ['بحريني', 'Bahraini'], ['عماني', 'Omani'], ['أردني', 'Jordanian'], ['مغربي', 'Moroccan'], ['تونسي', 'Tunisian']];

        foreach ($countries as $i => $country) {
            currencies::create(['name' => ['ar' => $cur[$i][0], 'en' => $cur[$i][1]], 'id_country' => $country->id, 'default' => $i === 0, 'status' => true, 'user_add' => $uid]);
            nationalities::create(['name' => ['ar' => $nat[$i][0], 'en' => $nat[$i][1]], 'id_country' => $country->id, 'default' => $i === 0, 'status' => true, 'user_add' => $uid]);
        }
    }

    private function clients(countries $egypt)
    {
        $rows = [
            ['شركة النيل للتجارة', 'تجارة', 'أحمد سمير', 'active'],
            ['مجموعة الأهرام القابضة', 'استثمار', 'منى عبد الله', 'active'],
            ['مستشفى الشفاء التخصصي', 'رعاية صحية', 'د. خالد فؤاد', 'in_progress'],
            ['مدارس المستقبل الدولية', 'تعليم', 'سارة إبراهيم', 'active'],
            ['شركة الدلتا للمقاولات', 'مقاولات', 'محمود حسن', 'new'],
            ['فندق جراند بلازا', 'سياحة وفنادق', 'ياسر علي', 'in_progress'],
            ['شركة الريادة للبرمجيات', 'تقنية المعلومات', 'نهى مصطفى', 'active'],
            ['صيدليات الحياة', 'أدوية', 'عمرو عادل', 'new'],
            ['مصنع الوفاء للأغذية', 'صناعات غذائية', 'هبة كمال', 'closed'],
            ['شركة السلام للنقل', 'نقل ولوجستيات', 'طارق يوسف', 'active'],
        ];

        return collect($rows)->map(fn ($r, $i) => Client::create([
            'name' => $r[0], 'email' => 'client' . ($i + 1) . self::MARKER, 'phone' => '0100' . str_pad((string) (1000000 + $i * 7919), 7, '0', STR_PAD_LEFT),
            'status' => $r[3], 'address' => 'القاهرة - شارع ' . ($i + 10), 'country_id' => $egypt->id, 'job' => $r[1],
            'contact_name' => $r[2], 'contact_job' => 'مدير المشتريات', 'contact_phone' => '0111' . str_pad((string) (2000000 + $i * 337), 7, '0', STR_PAD_LEFT),
            'contact_email' => 'contact' . ($i + 1) . self::MARKER, 'is_main_contact' => true,
            'created_at' => now()->subMonths($i % 6)->subDays($i), 'updated_at' => now(),
        ]));
    }

    private function projects($clients, countries $egypt)
    {
        $rows = [
            ['نظام إدارة المخزون', 'programming', 'in_progress', 'high'], ['حملة تسويق رقمي', 'marketing', 'completed', 'medium'],
            ['بوابة المرضى الإلكترونية', 'programming', 'in_progress', 'critical'], ['منصة التعليم عن بعد', 'programming', 'new', 'high'],
            ['تصميم الهوية البصرية', 'design', 'completed', 'low'], ['نظام حجوزات الفندق', 'crm', 'in_progress', 'high'],
            ['تدريب فريق المبيعات', 'training', 'closed', 'medium'], ['تطبيق طلب الأدوية', 'programming', 'new', 'medium'],
            ['استشارات إدارية', 'management', 'in_progress', 'low'], ['نظام تتبع الأسطول', 'crm', 'in_progress', 'high'],
        ];

        return collect($rows)->map(fn ($r, $i) => Project::create([
            'client_id' => $clients[$i]->id, 'country_id' => $egypt->id, 'name' => $r[0],
            'description' => 'وصف مختصر لمشروع ' . $r[0], 'details' => 'تفاصيل تنفيذ مشروع ' . $r[0] . ' ومراحل التسليم المتفق عليها.',
            'project_type' => $r[1], 'programming_type' => $r[1] === 'programming' ? 'web' : null,
            'phase' => $r[1] === 'programming' ? 'development' : null, 'status' => $r[2], 'priority' => $r[3],
            'start_date' => now()->subMonths(4)->addDays($i * 5)->toDateString(),
            // two projects are deliberately overdue to light up the KPI
            'end_date' => now()->addDays($i < 2 ? -10 : 20 + $i * 15)->toDateString(),
        ]));
    }

    private function offers($clients, $projects, ?User $owner)
    {
        $statuses = ['new', 'under_review', 'approved', 'contracting', 'pending', 'signed', 'signed', 'rejected', 'closed', 'signed'];
        $service  = app(OfferService::class);

        $offers = collect($statuses)->map(function ($status, $i) use ($clients, $projects) {
            return Offer::create([
                'client_id' => $clients[$i]->id, 'project_id' => $projects[$i]->id,
                'start_date' => now()->subDays(40 - $i * 3)->toDateString(), 'end_date' => now()->addDays(20 + $i)->toDateString(),
                'details' => 'عرض سعر لتنفيذ ' . $projects[$i]->name, 'description' => 'يشمل التوريد والتركيب والدعم الفني لمدة عام.',
                'amount' => 25000 + $i * 12500, 'include_tax' => $i % 2 === 0, 'status' => $status,
                'reject_reason' => $status === 'rejected' ? 'السعر أعلى من الميزانية المتاحة' : null,
                'close_reason' => $status === 'closed' ? 'تم تأجيل المشروع من طرف العميل' : null,
                'created_at' => now()->subDays(45 - $i * 4), 'updated_at' => now(),
            ]);
        });

        $types = ['اتصال هاتفي', 'اجتماع', 'بريد إلكتروني', 'زيارة ميدانية', 'واتساب'];
        if ($owner) {
            foreach ($offers as $i => $offer) {
                $service->addFollowup($offer, [
                    'follow_up_date' => now()->subDays(10 - $i)->toDateString(),
                    'type'           => $types[$i % count($types)],
                    'description'    => 'متابعة العرض مع العميل ومناقشة الملاحظات.',
                ], $owner->id);
            }
        }

        return $offers;
    }

    private function contracts($clients, $projects, $offers): void
    {
        $service = app(ContractService::class);
        $types   = array_keys(Contract::TYPES);
        $statusOf = ['active', 'active', 'active', 'draft', 'active', 'completed', 'active', 'suspended', 'active', 'active'];

        foreach (range(0, 9) as $i) {
            $amount = 60000 + $i * 15000;
            $start  = now()->subMonths(5)->addDays($i * 7);
            $offer  = $offers[$i];

            $service->save(null, [
                'client_id' => $clients[$i]->id, 'project_id' => $projects[$i]->id,
                'offer_id' => $offer->client_id === $clients[$i]->id ? $offer->id : null,
                'type' => $types[$i % count($types)], 'start_date' => $start->toDateString(),
                'end_date' => $start->copy()->addYear()->toDateString(), 'amount' => $amount,
                'include_tax' => true, 'status' => $statusOf[$i],
            ], [
                ['title' => 'نطاق العمل', 'body' => 'تنفيذ جميع الأعمال الموضحة في العرض الفني والمالي.'],
                ['title' => 'مدة التنفيذ', 'body' => 'يلتزم الطرف الأول بالتسليم خلال المدة المحددة بالعقد.'],
                ['title' => 'الضمان', 'body' => 'ضمان لمدة اثني عشر شهرًا من تاريخ التسليم النهائي.'],
            ], [
                ['payment_type' => 'milestone', 'title' => 'دفعة التعاقد', 'stage' => 'contract', 'condition' => 'date',
                    'due_date' => $start->copy()->addDays(5)->toDateString(), 'amount' => round($amount * .4, 2), 'is_paid' => true],
                ['payment_type' => 'milestone', 'title' => 'دفعة التوريد', 'stage' => 'supply', 'condition' => 'date',
                    'due_date' => now()->addDays($i * 4 - 12)->toDateString(), 'amount' => round($amount * .35, 2), 'is_paid' => $i % 3 === 0],
                ['payment_type' => 'milestone', 'title' => 'دفعة التشغيل', 'stage' => 'operation', 'condition' => 'date',
                    'due_date' => now()->addDays(30 + $i * 6)->toDateString(), 'amount' => round($amount * .25, 2), 'is_paid' => false],
            ]);
        }
    }

    private function financeSetup(): array
    {
        $accounts = collect([
            ['الخزينة الرئيسية', 'cash', 250000, null, true], ['البنك الأهلي المصري', 'bank', 900000, 'البنك الأهلي', false],
            ['بنك مصر', 'bank', 650000, 'بنك مصر', false], ['البنك التجاري الدولي', 'bank', 480000, 'CIB', false],
            ['محفظة فودافون كاش', 'wallet', 40000, null, false], ['حساب إنستاباي', 'instapay', 60000, null, false],
            ['خزينة الفرع', 'cash', 75000, null, false], ['حساب الاستثمار', 'investment', 1200000, 'بنك القاهرة', false],
            ['عهدة المبيعات', 'cash', 20000, null, false], ['حساب الرواتب', 'bank', 300000, 'البنك الأهلي', false],
        ])->map(fn ($a, $i) => Account::create([
            'name' => $a[0], 'type' => $a[1], 'opening_balance' => $a[2], 'current_balance' => $a[2], 'bank' => $a[3],
            'is_main' => $a[4], 'status' => true, 'account_number' => '1000-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
            'notes' => 'حساب تجريبي',
        ]));

        $expense = collect(['إيجار المقر', 'رواتب الموظفين', 'كهرباء ومياه', 'مستلزمات مكتبية', 'تسويق وإعلان'])
            ->map(fn ($n) => Item::create(['name' => $n, 'type' => 'مصروف', 'status' => 'active']));
        $income = collect(['تحصيل دفعات عقود', 'خدمات استشارية', 'دعم فني', 'مبيعات تراخيص', 'تدريب'])
            ->map(fn ($n) => Item::create(['name' => $n, 'type' => 'إيراد', 'status' => 'active']));

        return [$accounts, $expense, $income];
    }

    private function transactions($accounts, $expenseItems, $incomeItems, $clients, int $uid): void
    {
        $tx  = app(TransactionService::class);
        $box = $accounts[0];

        // 10 collections + 10 expenses spread over the last 10 months (feeds the cash-flow chart).
        foreach (range(0, 9) as $i) {
            $date = Carbon::today()->subMonths(9 - $i)->startOfMonth()->addDays(min(25, 3 + $i * 2));

            $tx->createCollection([
                'from_account_id' => $accounts[7]->id, 'to_account_id' => $accounts[1 + $i % 3]->id,
                'item_id' => $incomeItems[$i % 5]->id, 'amount' => 30000 + $i * 6500,
                'transaction_date' => $date->toDateString(), 'collection_type' => 'تحصيل من عميل',
                'client_id' => $clients[$i]->id, 'notes' => 'تحصيل دفعة من ' . $clients[$i]->name,
            ], $uid);

            $tx->createExpense([
                'from_account_id' => $accounts[1 + $i % 3]->id, 'to_account_id' => $box->id,
                'item_id' => $expenseItems[$i % 5]->id, 'amount' => 12000 + $i * 2500,
                'transaction_date' => $date->copy()->addDays(2)->toDateString(), 'notes' => 'مصروف ' . $expenseItems[$i % 5]->name,
            ], $uid);
        }
    }

    private function hr()
    {
        $shifts = collect([
            ['الوردية الصباحية', '08:00', '16:00', 6], ['الوردية المسائية', '16:00', '23:59', 6], ['الوردية الليلية', '00:00', '08:00', 8],
            ['دوام مرن', '10:00', '18:00', 5], ['نصف دوام صباحي', '08:00', '12:00', 4], ['نصف دوام مسائي', '14:00', '18:00', 4],
            ['دوام نهاية الأسبوع', '09:00', '17:00', 4], ['دوام رمضان', '09:00', '15:00', 6], ['الدعم الفني', '07:00', '15:00', 6],
            ['المبيعات الميدانية', '09:00', '17:00', 7],
        ])->map(fn ($s) => Shift::create([
            'name' => $s[0], 'days' => ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday'],
            'start_time' => $s[1] . ':00', 'end_time' => $s[2] . ':00', 'leave_allowance' => $s[3],
        ]));

        $people = [
            ['محمد عبد الرحمن', 'ذكر', 'مدير المبيعات', 'المبيعات', 18000], ['فاطمة الزهراء علي', 'أنثى', 'محاسبة', 'المالية', 12000],
            ['أحمد محمود', 'ذكر', 'مطور برمجيات', 'تقنية المعلومات', 15000], ['مريم حسن', 'أنثى', 'أخصائية موارد بشرية', 'الموارد البشرية', 11000],
            ['يوسف إبراهيم', 'ذكر', 'مندوب مبيعات', 'المبيعات', 8000], ['نورهان سامي', 'أنثى', 'مصممة جرافيك', 'التسويق', 9500],
            ['كريم عادل', 'ذكر', 'مهندس دعم فني', 'الدعم الفني', 10000], ['آية مصطفى', 'أنثى', 'خدمة عملاء', 'خدمة العملاء', 7000],
            ['عمر خالد', 'ذكر', 'مدير مشروعات', 'المشروعات', 17000], ['سلمى طارق', 'أنثى', 'مسؤولة تسويق رقمي', 'التسويق', 10500],
        ];

        $employees = collect($people)->map(fn ($p, $i) => Employee::create([
            'full_name' => $p[0], 'employee_code' => 'EMP-' . str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
            'email' => 'emp' . ($i + 1) . self::MARKER, 'phone' => '0122' . str_pad((string) (3000000 + $i * 911), 7, '0', STR_PAD_LEFT),
            'job_title' => $p[2], 'department' => $p[3], 'employment_status' => $i === 4 ? 'تحت التدريب' : 'دائم',
            'employment_type' => $i === 7 ? 'دوام جزئي' : 'دوام كامل', 'salary' => $p[4], 'basic_salary' => $p[4],
            'hiring_date' => now()->subYears(1 + $i % 4)->subDays($i * 11)->toDateString(),
            'birth_date' => now()->subYears(24 + $i * 2)->toDateString(), 'gender' => $p[1],
            'address' => 'القاهرة الجديدة - التجمع الخامس', 'status' => 'مفعل', 'shift_id' => $shifts[$i % 4]->id,
        ]));

        $year = (int) now()->year;
        foreach ($employees as $e) {
            LeaveBalance::create([
                'employee_id' => $e->id, 'year' => $year, 'total_days' => 21, 'used_days' => 0,
                'remaining_days' => 21, 'annual_days' => 15, 'casual_days' => 6,
            ]);
        }

        // 10 leave requests: mixed types and statuses (balance kept consistent by LeaveService).
        $leaves = app(LeaveService::class);
        $plan = [
            ['annual', 'approved', -20, 3], ['casual', 'approved', -6, 1], ['sick', 'approved', -2, 3], ['annual', 'pending', 7, 2],
            ['casual', 'pending', 12, 1], ['annual', 'rejected', 15, 4], ['unpaid', 'approved', -40, 2], ['annual', 'pending', 25, 3],
            ['other', 'approved', -1, 2], ['casual', 'pending', 4, 2],
        ];
        foreach ($plan as $i => [$type, $status, $offset, $days]) {
            $start = Carbon::today()->addDays($offset);
            if ($start->year !== $year) {
                $start = Carbon::create($year, 6, 1)->addDays($i * 3);
            }
            $leave = $leaves->save([
                'employee_id' => $employees[$i]->id, 'leave_type' => $type,
                'start_date' => $start->toDateString(), 'end_date' => $start->copy()->addDays($days - 1)->toDateString(),
                'reason' => 'ظروف شخصية', 'status' => 'pending',
            ]);
            if ($status !== 'pending') {
                $leaves->changeStatus($leave, $status);
            }
        }

        // Payroll for the current month + today's attendance.
        foreach ($employees as $i => $e) {
            $allow = 500 + $i * 100;
            $ded   = $i % 3 === 0 ? 250 : 0;
            Salary::create([
                'employee_id' => $e->id, 'month' => now()->format('Y-m'), 'basic_salary' => $e->basic_salary,
                'allowances' => $allow, 'deductions' => $ded, 'net_salary' => (float) $e->basic_salary + $allow - $ded,
                'status' => $i < 6 ? 'paid' : 'pending', 'notes' => 'راتب شهر ' . now()->translatedFormat('F'),
            ]);

            if ($i < 8) { // 8 of 10 present today
                $in  = Carbon::today()->setTime(8, 0)->addMinutes($i * 7);
                $out = $i < 5 ? $in->copy()->addHours(8) : null;
                Attendance::create([
                    'employee_id' => $e->id, 'attendance_date' => Carbon::today()->toDateString(),
                    'check_in' => $in, 'check_out' => $out, 'hours' => $out ? $in->diffInMinutes($out) : null,
                ]);
            }
        }

        return $employees;
    }

    /** 10 demo logins (password: 123456) linked to the demo employees, spread across 3 roles. */
    private function users($employees): void
    {
        $roles = [
            'sales-manager' => ['Dashboard', 'clients', 'client-list', 'client-create', 'client-edit', 'client-show', 'projects', 'project-list', 'project-show',
                'offers', 'offer-list', 'offer-create', 'offer-edit', 'offer-show', 'offer-followup', 'offer-status', 'contracts', 'contract-list', 'contract-show',
                'attendance', 'attendance-check-in', 'attendance-check-out', 'leaves', 'notifications'],
            'accountant'    => ['Dashboard', 'finance', 'finance-list', 'finance-create', 'finance-edit', 'finance-show', 'contracts', 'contract-list', 'contract-show',
                'clients', 'client-list', 'attendance', 'attendance-check-in', 'attendance-check-out', 'leaves', 'notifications'],
            'hr-officer'    => ['Dashboard', 'employees', 'employee-list', 'employee-create', 'employee-edit', 'employee-show', 'employee-salary', 'employee-shift',
                'leaves', 'leaves-list', 'leaves-create', 'leaves-edit', 'attendance', 'attendance-list', 'attendance-edit', 'attendance-check-in', 'attendance-check-out', 'notifications'],
        ];

        $existing = \Spatie\Permission\Models\Permission::pluck('name')->all();
        foreach ($roles as $name => $perms) {
            Role::findOrCreate($name, 'web')->syncPermissions(array_values(array_intersect($perms, $existing)));
        }

        $roleFor = ['sales-manager', 'accountant', 'hr-officer'];
        foreach ($employees as $i => $e) {
            $role = $roleFor[$i % 3];
            $user = new User(['name' => $e->full_name, 'email' => 'user' . ($i + 1) . self::MARKER, 'password' => Hash::make('123456')]);
            $user->forceFill(['roles_name' => [$role], 'Status' => 'Enabled', 'employee_id' => $e->id, 'email_verified_at' => now()])->save();
            $user->assignRole($role);
        }
    }
}
