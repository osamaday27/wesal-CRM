<?php

namespace App\Models;

use App\Models\Concerns\FlushesLookupCache;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Project extends Model
{
    use HasFactory, SoftDeletes, FlushesLookupCache;

    public const STATUSES          = ['new', 'in_progress', 'completed', 'closed'];
    public const TYPES             = ['marketing', 'programming', 'crm', 'design', 'management', 'training'];
    public const PROGRAMMING_TYPES = ['web', 'system', 'mobile', 'api', 'other'];
    public const PHASES            = ['analysis', 'design', 'development', 'testing', 'deployment'];
    public const PRIORITIES        = ['low', 'medium', 'high', 'critical'];

    protected $fillable = [
        'country_id',
        'client_id',
        'name',
        'description',
        'project_type',
        'programming_type',
        'phase',
        'details',
        'start_date',
        'end_date',
        'priority',
        'status',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date'   => 'date',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function country()
    {
        return $this->belongsTo(countries::class, 'country_id');
    }

    public function offers()
    {
        return $this->hasMany(Offer::class);
    }

    public function contracts()
    {
        return $this->hasMany(Contract::class);
    }
}
