<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Salary;
use Illuminate\Support\Facades\DB;

class SalaryService
{
    public function net(float|int|string|null $basic, float|int|string|null $allowances, float|int|string|null $deductions): float
    {
        return round((float) $basic + (float) $allowances - (float) $deductions, 2);
    }

    public function save(array $data, ?int $id = null): Salary
    {
        return DB::transaction(function () use ($data, $id) {
            $duplicate = Salary::query()
                ->where('employee_id', $data['employee_id'])
                ->where('month', $data['month'])
                ->when($id, fn ($q) => $q->whereKeyNot($id))
                ->lockForUpdate()
                ->exists();

            if ($duplicate) {
                throw new BusinessRuleException('يوجد مسير مسجل لهذا الموظف في نفس الشهر.', 'month');
            }

            $net = $this->net($data['basic_salary'] ?? 0, $data['allowances'] ?? 0, $data['deductions'] ?? 0);
            if ($net < 0) {
                throw new BusinessRuleException('صافي الراتب لا يمكن أن يكون سالبًا.', 'deductions');
            }

            $salary = $id ? Salary::query()->findOrFail($id) : new Salary();
            $salary->fill([
                'employee_id'  => $data['employee_id'],
                'month'        => $data['month'],
                'basic_salary' => $data['basic_salary'] ?? 0,
                'allowances'   => $data['allowances'] ?? 0,
                'deductions'   => $data['deductions'] ?? 0,
                'net_salary'   => $net,
                'status'       => $data['status'],
                'notes'        => $data['notes'] ?? null,
            ])->save();

            return $salary;
        });
    }

    public function delete(Salary $salary): void
    {
        $salary->delete();
    }
}
