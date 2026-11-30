<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    protected $fillable = [
        'employee_id',
        'check_in',
        'check_out',
        'hours',
        'attendance_date',
    ];

    protected $casts = [
        'check_in'        => 'datetime',
        'check_out'       => 'datetime',
        'attendance_date' => 'date',
        'hours'           => 'integer', // stored in minutes
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}
