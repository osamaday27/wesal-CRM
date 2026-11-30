<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Leave extends Model
{
    public const TYPES    = ['annual', 'casual', 'sick', 'unpaid', 'other'];
    public const STATUSES = ['pending', 'approved', 'rejected', 'cancelled'];

    /** Remix icons used across the leaves module (one source of truth). */
    public const TYPE_ICONS = [
        'annual' => 'ri-sun-line',
        'casual' => 'ri-cup-line',
        'sick'   => 'ri-heart-pulse-line',
        'unpaid' => 'ri-wallet-3-line',
        'other'  => 'ri-more-2-fill',
    ];

    public const STATUS_ICONS = [
        'pending'   => 'ri-time-line',
        'approved'  => 'ri-checkbox-circle-line',
        'rejected'  => 'ri-close-circle-line',
        'cancelled' => 'ri-forbid-line',
    ];

    protected $fillable = [
        'employee_id',
        'shift_id',
        'leave_type',
        'start_date',
        'end_date',
        'days_count',
        'reason',
        'status',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date'   => 'date',
        'days_count' => 'integer',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function shift()
    {
        return $this->belongsTo(Shift::class);
    }

    public function scopeApproved($q)
    {
        return $q->where('status', 'approved');
    }

    public function scopeActive($q)
    {
        return $q->whereNotIn('status', ['rejected', 'cancelled']);
    }

    public function scopeForYear($q, int $year)
    {
        return $q->whereYear('start_date', $year);
    }

    /** Whether this leave type consumes the employee's paid balance. */
    public function consumesBalance(): bool
    {
        return in_array($this->leave_type, ['annual', 'casual'], true);
    }
}
