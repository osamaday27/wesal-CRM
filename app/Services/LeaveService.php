<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Employee;
use App\Models\Leave;
use App\Models\LeaveBalance;
use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Leave requests and their effect on the yearly leave balance.
 * Only "annual" and "casual" leaves consume balance; a leave consumes
 * balance while its status is pending or approved.
 */
class LeaveService
{
    public const DEFAULT_SHIFT_ALLOWANCE = 4;

    public function days(string $start, string $end): int
    {
        return Carbon::parse($start)->startOfDay()->diffInDays(Carbon::parse($end)->startOfDay()) + 1;
    }

    /**
     * Creates or updates a leave request.
     *
     * @param array{employee_id:int, leave_type:string, start_date:string, end_date:string, reason?:?string, shift_id?:?int, status?:string} $data
     */
    public function save(array $data, ?Leave $existing = null): Leave
    {
        return DB::transaction(function () use ($data, $existing) {
            $employee = Employee::query()->findOrFail($data['employee_id']);
            $status   = $data['status'] ?? 'pending';
            $days     = $this->days($data['start_date'], $data['end_date']);
            $shiftId  = ($data['shift_id'] ?? null) ?: $employee->shift_id;

            $this->assertNoOverlap($employee->id, $data['start_date'], $data['end_date'], $existing?->id);

            // Give back what the old version of this leave consumed before re-checking.
            if ($existing) {
                $existing = Leave::query()->lockForUpdate()->findOrFail($existing->id);
                $this->restore($existing);
            }

            $leave = $existing ?? new Leave();
            $leave->fill([
                'employee_id' => $employee->id,
                'shift_id'    => $shiftId,
                'leave_type'  => $data['leave_type'],
                'start_date'  => $data['start_date'],
                'end_date'    => $data['end_date'],
                'days_count'  => $days,
                'reason'      => $data['reason'] ?? null,
                'status'      => $status,
            ]);

            if ($this->consumes($leave)) {
                $allowance = $this->shiftAllowance($shiftId);
                if ($days > $allowance) {
                    throw new BusinessRuleException("عدد الأيام المطلوبة أكبر من المسموح به (المتاح: {$allowance} يوم)", 'start_date');
                }
                $this->consume($leave);
            }

            $leave->save();

            return $leave;
        });
    }

    /** Status transition (approve / reject / cancel) keeping the balance consistent. */
    public function changeStatus(Leave $leave, string $status): Leave
    {
        return DB::transaction(function () use ($leave, $status) {
            $leave = Leave::query()->lockForUpdate()->findOrFail($leave->id);
            $wasConsuming = $this->consumes($leave);
            $leave->status = $status;
            $nowConsuming = $this->consumes($leave);

            if ($wasConsuming && ! $nowConsuming) {
                $leave->status = 'pending'; // restore() needs the consuming state
                $this->restore($leave);
                $leave->status = $status;
            } elseif (! $wasConsuming && $nowConsuming) {
                $this->consume($leave);
            }

            $leave->save();

            return $leave;
        });
    }

    public function delete(Leave $leave): void
    {
        DB::transaction(function () use ($leave) {
            $leave = Leave::query()->lockForUpdate()->findOrFail($leave->id);
            $this->restore($leave);
            $leave->delete();
        });
    }

    private function consumes(Leave $leave): bool
    {
        return $leave->consumesBalance() && in_array($leave->status, ['pending', 'approved'], true);
    }

    private function consume(Leave $leave): void
    {
        $days    = $leave->days_count ?: $this->days($leave->start_date, $leave->end_date);
        $balance = $this->balanceFor($leave);

        if (! $balance) {
            throw new BusinessRuleException('لا يوجد رصيد إجازات لهذا الموظف في هذه السنة', 'start_date');
        }

        $typeField = $leave->leave_type === 'casual' ? 'casual_days' : 'annual_days';
        $typeLabel = $leave->leave_type === 'casual' ? 'العارضة' : 'السنوية';

        if ($days > $balance->{$typeField}) {
            throw new BusinessRuleException("رصيد الإجازات {$typeLabel} غير كافٍ (المتاح: {$balance->{$typeField}} يوم)", 'start_date');
        }
        if ($days > $balance->remaining_days) {
            throw new BusinessRuleException("الرصيد الإجمالي غير كافٍ (المتبقي: {$balance->remaining_days} يوم)", 'start_date');
        }

        $balance->{$typeField}  -= $days;
        $balance->used_days     += $days;
        $balance->remaining_days = max(0, $balance->remaining_days - $days);
        $balance->save();
    }

    private function restore(Leave $leave): void
    {
        if (! $this->consumes($leave)) {
            return;
        }

        $balance = $this->balanceFor($leave);
        if (! $balance) {
            return;
        }

        $days      = $leave->days_count ?: $this->days($leave->start_date, $leave->end_date);
        $typeField = $leave->leave_type === 'casual' ? 'casual_days' : 'annual_days';

        $balance->{$typeField}  += $days;
        $balance->used_days      = max(0, $balance->used_days - $days);
        $balance->remaining_days = min($balance->total_days, $balance->remaining_days + $days);
        $balance->save();
    }

    private function balanceFor(Leave $leave): ?LeaveBalance
    {
        return LeaveBalance::query()
            ->where('employee_id', $leave->employee_id)
            ->where('year', Carbon::parse($leave->start_date)->year)
            ->lockForUpdate()
            ->first();
    }

    private function shiftAllowance(?int $shiftId): int
    {
        $allowance = $shiftId ? Shift::query()->whereKey($shiftId)->value('leave_allowance') : null;

        return $allowance ? (int) $allowance : self::DEFAULT_SHIFT_ALLOWANCE;
    }

    private function assertNoOverlap(int $employeeId, string $start, string $end, ?int $ignoreId): void
    {
        $overlap = Leave::query()
            ->where('employee_id', $employeeId)
            ->active()
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->whereDate('start_date', '<=', $end)
            ->whereDate('end_date', '>=', $start)
            ->exists();

        if ($overlap) {
            throw new BusinessRuleException('هناك طلب إجازة متداخل لنفس الموظف.', 'start_date');
        }
    }
}
