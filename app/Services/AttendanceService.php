<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Attendance;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/** Attendance durations are stored in minutes in the `hours` column. */
class AttendanceService
{
    public function today(int $employeeId): ?Attendance
    {
        return Attendance::query()
            ->where('employee_id', $employeeId)
            ->whereDate('attendance_date', $this->now()->toDateString())
            ->first();
    }

    public function checkIn(int $employeeId): Attendance
    {
        return DB::transaction(function () use ($employeeId) {
            $now = $this->now();
            $attendance = Attendance::query()
                ->where('employee_id', $employeeId)
                ->whereDate('attendance_date', $now->toDateString())
                ->lockForUpdate()
                ->first();

            if ($attendance?->check_in) {
                throw new BusinessRuleException('تم تسجيل حضورك بالفعل اليوم.');
            }

            $attendance ??= new Attendance(['employee_id' => $employeeId, 'attendance_date' => $now->toDateString()]);
            $attendance->check_in = $now;
            $attendance->save();

            return $attendance;
        });
    }

    public function checkOut(int $employeeId): Attendance
    {
        return DB::transaction(function () use ($employeeId) {
            $now = $this->now();
            $attendance = Attendance::query()
                ->where('employee_id', $employeeId)
                ->whereDate('attendance_date', $now->toDateString())
                ->lockForUpdate()
                ->first();

            if (! $attendance || ! $attendance->check_in) {
                throw new BusinessRuleException('لم يتم تسجيل حضور اليوم.');
            }
            if ($attendance->check_out) {
                throw new BusinessRuleException('تم تسجيل الانصراف بالفعل.');
            }
            if ($now->lessThanOrEqualTo($attendance->check_in)) {
                throw new BusinessRuleException('وقت الانصراف يجب أن يكون بعد وقت الحضور.');
            }

            $attendance->check_out = $now;
            $attendance->hours     = $attendance->check_in->diffInMinutes($now);
            $attendance->save();

            return $attendance;
        });
    }

    /** @param array{employee_id:int,date:string,check_in:string,check_out:?string} $data times as H:i */
    public function update(Attendance $attendance, array $data): Attendance
    {
        $in  = Carbon::parse($data['date'] . ' ' . $data['check_in']);
        $out = ! empty($data['check_out']) ? Carbon::parse($data['date'] . ' ' . $data['check_out']) : null;

        $attendance->update([
            'employee_id'     => $data['employee_id'],
            'attendance_date' => $data['date'],
            'check_in'        => $in,
            'check_out'       => $out,
            'hours'           => $out ? $in->diffInMinutes($out) : null,
        ]);

        return $attendance;
    }

    private function now(): Carbon
    {
        return Carbon::now(config('app.timezone', 'Africa/Cairo'));
    }
}
