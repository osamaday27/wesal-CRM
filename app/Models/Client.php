<?php

namespace App\Models;

use App\Models\Concerns\FlushesLookupCache;
use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    use FlushesLookupCache;

    public const STATUSES = ['new', 'in_progress', 'active', 'closed'];

    protected $fillable = [
        'name', 'email', 'phone', 'status',
        'address', 'country', 'country_id',
        'job',
        'contact_name', 'contact_job',
        'contact_phone', 'contact_email',
        'is_primary', 'is_main_contact',
    ];

    protected $casts = [
        'is_primary'      => 'boolean',
        'is_main_contact' => 'boolean',
    ];

    public function country()
    {
        return $this->belongsTo(countries::class, 'country_id');
    }

    /** @deprecated kept for old views; use country() */
    public function countryRelation()
    {
        return $this->country();
    }

    public function projects()
    {
        return $this->hasMany(Project::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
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
