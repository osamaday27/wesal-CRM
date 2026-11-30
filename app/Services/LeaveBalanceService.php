<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Employee;
use App\Models\LeaveBalance;
use Illuminate\Support\Facades\DB;

class LeaveBalanceService
{
    public function save(array $data, ?int $id = null): LeaveBalance
    {
        return DB::transaction(function () use ($data, $id) {
            $duplicate = LeaveBalance::query()
                ->where('employee_id', $data['employee_id'])
                ->where('year', $data['year'])
                ->when($id, fn ($q) => $q->whereKeyNot($id))
                ->exists();

            if ($duplicate) {
                throw new BusinessRuleException('يوجد رصيد مسجل لهذا الموظف في نفس السنة.', 'year');
            }

            $total = (int) $data['total_days'];
            $used  = (int) $data['used_days'];

            $balance = $id ? LeaveBalance::query()->lockForUpdate()->findOrFail($id) : new LeaveBalance();
            $balance->fill([
                'employee_id'    => $data['employee_id'],
                'year'           => $data['year'],
                'total_days'     => $total,
                'used_days'      => $used,
                'remaining_days' => max(0, $total - $used),
                'annual_days'    => (int) $data['annual_days'],
                'casual_days'    => (int) $data['casual_days'],
            ])->save();

            if (! empty($data['shift_id'])) {
                Employee::query()->whereKey($data['employee_id'])->update(['shift_id' => $data['shift_id']]);
            }

            return $balance;
        });
    }

    public function delete(LeaveBalance $balance): void
    {
        $balance->delete();
    }
}
