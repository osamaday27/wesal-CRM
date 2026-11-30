<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeaveBalance extends Model
{
    protected $table = 'leave_balances';

    protected $fillable = [
        'employee_id', 'year',
        'total_days', 'used_days', 'remaining_days',
        'annual_days', 'casual_days',
    ];

    protected $casts = [
        'year'           => 'integer',
        'total_days'     => 'integer',
        'used_days'      => 'integer',
        'remaining_days' => 'integer',
        'annual_days'    => 'integer',
        'casual_days'    => 'integer',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }
}
