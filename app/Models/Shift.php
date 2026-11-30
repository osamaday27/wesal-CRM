<?php

namespace App\Models;

use App\Models\Concerns\FlushesLookupCache;
use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    use FlushesLookupCache;

    public const DAYS = ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday'];

    protected $fillable = ['name', 'days', 'start_time', 'end_time', 'leave_allowance'];

    protected $casts = [
        'days'            => 'array',
        'leave_allowance' => 'integer',
    ];

    public function employees()
    {
        return $this->hasMany(Employee::class, 'shift_id');
    }

    public function leaves()
    {
        return $this->hasMany(Leave::class);
    }
}
