<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Attendance;
use App\Models\Client;
use App\Models\Contract;
use App\Models\ContractPayment;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\Offer;
use App\Models\Project;
use App\Models\Salary;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Aggregated KPIs for the executive dashboard. Every metric is a single
 * aggregate query; the whole payload is cached briefly.
 */
class DashboardService
{
    public const TTL = 300;

    public function data(): array
    {
        return Cache::remember('dashboard.kpis.' . app()->getLocale(), self::TTL, fn () => $this->build());
    }

    public function flush(): void
    {
        foreach (['ar', 'en'] as $locale) {
            Cache::forget('dashboard.kpis.' . $locale);
        }
    }

    private function build(): array
    {
        $today      = Carbon::today();
        $monthStart = $today->copy()->startOfMonth();
        $lastMonth  = [$monthStart->copy()->subMonth(), $monthStart->copy()->subDay()];

        return [
            'clients'    => $this->clients($monthStart, $lastMonth),
            'projects'   => $this->projects($today),
            'offers'     => $this->offers(),
            'contracts'  => $this->contracts($today),
            'finance'    => $this->finance($monthStart, $lastMonth),
            'hr'         => $this->hr($today),
            'charts'     => [
                'cashflow'         => $this->monthlyCashflow(12),
                'offers_status'    => $this->groupCount(Offer::query(), 'status'),
                'projects_status'  => $this->groupCount(Project::query(), 'status'),
                'contracts_type'   => $this->groupSum(Contract::query(), 'type', 'amount'),
                'clients_growth'   => $this->monthlyCount(Client::query(), 'created_at', 6),
            ],
            'lists'      => [
                'upcoming_payments' => ContractPayment::query()
                    ->with('contract:id,client_id', 'contract.client:id,name')
                    ->where('is_paid', false)
                    ->whereBetween('due_date', [$today->copy()->subDays(30), $today->copy()->addDays(30)])
                    ->orderBy('due_date')->limit(6)->get(),
                'latest_offers'     => Offer::query()->with('client:id,name')->latest()->limit(6)->get(),
                'pending_leaves'    => Leave::query()->with('employee:id,full_name')->where('status', 'pending')->orderBy('start_date')->limit(6)->get(),
                'top_clients'       => Transaction::query()
                    ->select('client_id', DB::raw('SUM(amount) AS total'))
                    ->where('type', Transaction::TYPE_COLLECTION)->whereNotNull('client_id')
                    ->groupBy('client_id')->orderByDesc('total')->limit(5)
                    ->with('client:id,name')->get(),
            ],
            'generated_at' => now(),
        ];
    }

    private function clients(Carbon $monthStart, array $lastMonth): array
    {
        $row = Client::query()
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw("SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active")
            ->selectRaw('SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) AS this_month', [$monthStart])
            ->selectRaw('SUM(CASE WHEN created_at BETWEEN ? AND ? THEN 1 ELSE 0 END) AS last_month', [$lastMonth[0], $lastMonth[1]->copy()->endOfDay()])
            ->first();

        return [
            'total'      => (int) $row->total,
            'active'     => (int) $row->active,
            'this_month' => (int) $row->this_month,
            'trend'      => $this->trend((int) $row->this_month, (int) $row->last_month),
        ];
    }

    private function projects(Carbon $today): array
    {
        $row = Project::query()
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw("SUM(CASE WHEN status = 'in_progress' THEN 1 ELSE 0 END) AS in_progress")
            ->selectRaw("SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed")
            ->selectRaw("SUM(CASE WHEN end_date < ? AND status NOT IN ('completed','closed') THEN 1 ELSE 0 END) AS overdue", [$today->toDateString()])
            ->first();

        $total = (int) $row->total;

        return [
            'total'           => $total,
            'in_progress'     => (int) $row->in_progress,
            'overdue'         => (int) $row->overdue,
            'completion_rate' => $total ? round(((int) $row->completed / $total) * 100, 1) : 0,
        ];
    }

    private function offers(): array
    {
        $open = Offer::OPEN_STATUSES;
        $in   = implode(',', array_fill(0, count($open), '?'));

        $row = Offer::query()
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw("SUM(CASE WHEN status IN ($in) THEN 1 ELSE 0 END) AS open_count", $open)
            ->selectRaw("SUM(CASE WHEN status IN ($in) THEN amount ELSE 0 END) AS open_value", $open)
            ->selectRaw("SUM(CASE WHEN status = 'signed' THEN 1 ELSE 0 END) AS won")
            ->selectRaw("SUM(CASE WHEN status IN ('rejected','closed') THEN 1 ELSE 0 END) AS lost")
            ->first();

        $decided = (int) $row->won + (int) $row->lost;

        return [
            'total'      => (int) $row->total,
            'open'       => (int) $row->open_count,
            'open_value' => (float) $row->open_value,
            'won'        => (int) $row->won,
            'win_rate'   => $decided ? round(((int) $row->won / $decided) * 100, 1) : 0,
        ];
    }

    private function contracts(Carbon $today): array
    {
        $contracts = Contract::query()
            ->selectRaw("SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active")
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('COALESCE(SUM(amount), 0) AS value')
            ->first();

        $payments = ContractPayment::query()
            ->whereHas('contract')
            ->selectRaw('COALESCE(SUM(CASE WHEN is_paid = 1 THEN amount ELSE 0 END), 0) AS collected')
            ->selectRaw('COALESCE(SUM(CASE WHEN is_paid = 0 THEN amount ELSE 0 END), 0) AS outstanding')
            ->selectRaw('SUM(CASE WHEN is_paid = 0 AND due_date < ? THEN 1 ELSE 0 END) AS overdue_count', [$today->toDateString()])
            ->selectRaw('COALESCE(SUM(CASE WHEN is_paid = 0 AND due_date < ? THEN amount ELSE 0 END), 0) AS overdue_value', [$today->toDateString()])
            ->first();

        $scheduled = (float) $payments->collected + (float) $payments->outstanding;

        return [
            'total'           => (int) $contracts->total,
            'active'          => (int) $contracts->active,
            'value'           => (float) $contracts->value,
            'collected'       => (float) $payments->collected,
            'outstanding'     => (float) $payments->outstanding,
            'overdue_count'   => (int) $payments->overdue_count,
            'overdue_value'   => (float) $payments->overdue_value,
            'collection_rate' => $scheduled ? round(((float) $payments->collected / $scheduled) * 100, 1) : 0,
        ];
    }

    private function finance(Carbon $monthStart, array $lastMonth): array
    {
        $sum = fn (string $type, $from, $to) => (float) Transaction::query()
            ->where('type', $type)
            ->whereBetween('transaction_date', [$from->toDateString(), $to->toDateString()])
            ->sum('amount');

        $income      = $sum(Transaction::TYPE_COLLECTION, $monthStart, Carbon::today());
        $expense     = $sum(Transaction::TYPE_EXPENSE, $monthStart, Carbon::today());
        $lastIncome  = $sum(Transaction::TYPE_COLLECTION, $lastMonth[0], $lastMonth[1]);
        $lastExpense = $sum(Transaction::TYPE_EXPENSE, $lastMonth[0], $lastMonth[1]);

        return [
            'balance'        => (float) Account::query()->sum('current_balance'),
            'accounts'       => Account::query()->count(),
            'income'         => $income,
            'expense'        => $expense,
            'net'            => $income - $expense,
            'income_trend'   => $this->trend($income, $lastIncome),
            'expense_trend'  => $this->trend($expense, $lastExpense),
        ];
    }

    private function hr(Carbon $today): array
    {
        $employees = Employee::query()->count();
        $present   = Attendance::query()->whereDate('attendance_date', $today)->whereNotNull('check_in')->count();
        $onLeave   = Leave::query()->where('status', 'approved')
            ->whereDate('start_date', '<=', $today)->whereDate('end_date', '>=', $today)->count();

        return [
            'employees'       => $employees,
            'present_today'   => $present,
            'on_leave_today'  => $onLeave,
            'attendance_rate' => $employees ? round(($present / $employees) * 100, 1) : 0,
            'pending_leaves'  => Leave::query()->where('status', 'pending')->count(),
            'payroll_month'   => (float) Salary::query()->where('month', $today->format('Y-m'))->sum('net_salary'),
        ];
    }

    /** @return array{labels: string[], income: float[], expense: float[]} */
    private function monthlyCashflow(int $months): array
    {
        $start = Carbon::today()->startOfMonth()->subMonths($months - 1);
        $rows  = Transaction::query()
            ->selectRaw($this->monthExpr('transaction_date') . ' AS ym, type, SUM(amount) AS total')
            ->where('transaction_date', '>=', $start->toDateString())
            ->groupBy('ym', 'type')
            ->get()
            ->groupBy('ym');

        $labels = $income = $expense = [];
        for ($i = 0; $i < $months; $i++) {
            $m        = $start->copy()->addMonths($i);
            $key      = $m->format('Y-m');
            $labels[] = $m->translatedFormat('M Y');
            $bucket   = $rows->get($key, collect())->keyBy('type');
            $income[]  = round((float) ($bucket[Transaction::TYPE_COLLECTION]->total ?? 0), 2);
            $expense[] = round((float) ($bucket[Transaction::TYPE_EXPENSE]->total ?? 0), 2);
        }

        return compact('labels', 'income', 'expense');
    }

    private function monthlyCount($query, string $column, int $months): array
    {
        $start = Carbon::today()->startOfMonth()->subMonths($months - 1);
        $rows  = $query->selectRaw($this->monthExpr($column) . ' AS ym, COUNT(*) AS c')
            ->where($column, '>=', $start)
            ->groupBy('ym')->pluck('c', 'ym');

        $labels = $values = [];
        for ($i = 0; $i < $months; $i++) {
            $m        = $start->copy()->addMonths($i);
            $labels[] = $m->translatedFormat('M');
            $values[] = (int) ($rows[$m->format('Y-m')] ?? 0);
        }

        return compact('labels', 'values');
    }

    private function groupCount($query, string $column): array
    {
        return $query->select($column, DB::raw('COUNT(*) AS c'))->groupBy($column)->pluck('c', $column)
            ->map(fn ($v) => (int) $v)->all();
    }

    private function groupSum($query, string $column, string $sumColumn): array
    {
        return $query->select($column, DB::raw("SUM($sumColumn) AS s"))->groupBy($column)->pluck('s', $column)
            ->map(fn ($v) => round((float) $v, 2))->all();
    }

    private function monthExpr(string $column): string
    {
        return DB::getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', $column)"
            : "DATE_FORMAT($column, '%Y-%m')";
    }

    /** Percentage change vs. the previous period (null when there is no baseline). */
    private function trend(float $current, float $previous): ?float
    {
        if ($previous == 0.0) {
            return $current > 0 ? 100.0 : null;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}
