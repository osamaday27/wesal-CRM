<?php

namespace App\Services;

use App\Models\Employee;
use Illuminate\Support\Facades\DB;

class EmployeeService
{
    public function create(array $data): Employee
    {
        return Employee::create($this->only($data));
    }

    public function update(Employee $employee, array $data): Employee
    {
        $employee->update($this->only($data));

        return $employee;
    }

    /** Soft delete; detaches linked user accounts instead of cascading. */
    public function delete(Employee $employee): void
    {
        DB::transaction(function () use ($employee) {
            $employee->users()->update(['employee_id' => null]);
            $employee->delete();
        });
    }

    private function only(array $data): array
    {
        return array_intersect_key($data, array_flip((new Employee)->getFillable()));
    }
}
