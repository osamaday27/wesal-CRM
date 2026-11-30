<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Offer extends Model
{
    use HasFactory, SoftDeletes;

    const STATUS_NEW          = 'new';
    const STATUS_REJECTED     = 'rejected';
    const STATUS_CLOSED       = 'closed';
    const STATUS_SIGNED       = 'signed';
    const STATUS_PENDING      = 'pending';
    const STATUS_UNDER_REVIEW = 'under_review';
    const STATUS_APPROVED     = 'approved';
    const STATUS_CONTRACTING  = 'contracting';

    public const STATUSES = [
        self::STATUS_NEW, self::STATUS_UNDER_REVIEW, self::STATUS_APPROVED, self::STATUS_CONTRACTING,
        self::STATUS_REJECTED, self::STATUS_PENDING, self::STATUS_SIGNED, self::STATUS_CLOSED,
    ];

    /** Statuses considered "open" (still in the sales pipeline). */
    public const OPEN_STATUSES = [
        self::STATUS_NEW, self::STATUS_UNDER_REVIEW, self::STATUS_APPROVED,
        self::STATUS_CONTRACTING, self::STATUS_PENDING,
    ];

    protected $fillable = [
        'client_id',
        'project_id',
        'start_date',
        'end_date',
        'status',
        'details',
        'amount',
        'include_tax',
        'description',
        'attachment',
        'file_path',
        'notes',
        'contract_date',
        'waiting_date',
        'contract_file',
        'close_reason',
        'reject_reason',
    ];

    protected $casts = [
        'start_date'    => 'date',
        'end_date'      => 'date',
        'contract_date' => 'date',
        'waiting_date'  => 'date',
        'amount'        => 'decimal:2',
        'include_tax'   => 'boolean',
    ];

    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    public function project()
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    public function contracts()
    {
        return $this->hasMany(Contract::class, 'offer_id');
    }

    public function followups()
    {
        return $this->hasMany(OfferFollowup::class, 'offer_id');
    }

    public function latestFollowup()
    {
        return $this->hasOne(OfferFollowup::class, 'offer_id')->latestOfMany();
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_NEW          => 'جديد',
            self::STATUS_REJECTED     => 'تم رفض العرض',
            self::STATUS_CLOSED       => 'عرض مغلق',
            self::STATUS_SIGNED       => 'تم التعاقد',
            self::STATUS_PENDING      => 'قيد الانتظار',
            self::STATUS_UNDER_REVIEW => 'تحت المتابعة',
            self::STATUS_APPROVED     => 'تمت الموافقة على العرض',
            self::STATUS_CONTRACTING  => 'جارٍ التعاقد',
            default                   => 'غير معروف',
        };
    }
}
