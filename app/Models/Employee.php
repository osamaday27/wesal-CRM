<?php

namespace App\Models;

use App\Models\Concerns\FlushesLookupCache;
use App\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use HasFactory, SoftDeletes, FlushesLookupCache;

    protected $table = 'employees';

    protected $fillable = [
        'full_name',
        'employee_code',
        'email',
        'phone',
        'job_title',
        'department',
        'employment_status',
        'employment_type',
        'salary',
        'hiring_date',
        'birth_date',
        'gender',
        'address',
        'notes',
        'avatar',
        'status',
        'basic_salary',
        'shift_id',
    ];

    protected $casts = [
        'hiring_date'  => 'date',
        'birth_date'   => 'date',
        'salary'       => 'decimal:2',
        'basic_salary' => 'decimal:2',
    ];

    public function salaries(): HasMany
    {
        return $this->hasMany(Salary::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class, 'shift_id');
    }

    public function leaves(): HasMany
    {
        return $this->hasMany(Leave::class);
    }

    public function leaveBalances(): HasMany
    {
        return $this->hasMany(LeaveBalance::class);
    }

    public function leaveBalanceFor(int $year)
    {
        return $this->hasOne(LeaveBalance::class)->where('year', $year);
    }

    public function scopeWithBalanceYear($q, int $year)
    {
        return $q->with(['leaveBalances' => fn ($b) => $b->where('year', $year)]);
    }
}
