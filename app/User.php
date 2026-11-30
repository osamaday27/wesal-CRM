<?php

namespace App;

use App\Models\Employee;
use App\Models\OfferFollowup;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasRoles;

    /**
     * Only profile fields are mass assignable. Privileged fields
     * (roles_name, Status, employee_id) are set explicitly by UserService.
     */
    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'roles_name'        => 'array',
    ];

    protected static function newFactory()
    {
        return UserFactory::new();
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    public function offerFollowups()
    {
        return $this->hasMany(OfferFollowup::class);
    }
}
