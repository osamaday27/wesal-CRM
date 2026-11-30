<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Employee;
use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ShiftService
{
    /** @param int[] $employeeIds */
    public function save(array $data, array $employeeIds, ?int $id = null): Shift
    {
        $start = Carbon::createFromFormat('H:i', $data['start_time']);
        $end   = Carbon::createFromFormat('H:i', $data['end_time']);

        if ($end->lessThanOrEqualTo($start)) {
            throw new BusinessRuleException('وقت الانتهاء يجب أن يكون بعد وقت البدء.', 'end_time');
        }

        // Keep only valid days, de-duplicated, in week order.
        $days = array_values(array_intersect(Shift::DAYS, array_unique($data['days'])));
        $ids  = array_values(array_unique(array_map('intval', $employeeIds)));

        return DB::transaction(function () use ($data, $days, $start, $end, $ids, $id) {
            $shift = $id ? Shift::query()->lockForUpdate()->findOrFail($id) : new Shift();
            $shift->fill([
                'name'            => $data['name'],
                'days'            => $days,
                'start_time'      => $start->format('H:i:s'),
                'end_time'        => $end->format('H:i:s'),
                'leave_allowance' => (int) $data['leave_allowance'],
            ])->save();

            Employee::query()
                ->where('shift_id', $shift->id)
                ->when($ids, fn ($q) => $q->whereNotIn('id', $ids))
                ->update(['shift_id' => null]);

            if ($ids) {
                Employee::query()->whereIn('id', $ids)->update(['shift_id' => $shift->id]);
            }

            return $shift;
        });
    }

    public function delete(Shift $shift): void
    {
        DB::transaction(function () use ($shift) {
            Employee::query()->where('shift_id', $shift->id)->update(['shift_id' => null]);
            $shift->delete();
        });
    }
}
