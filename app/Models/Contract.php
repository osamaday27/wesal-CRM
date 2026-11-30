<?php

namespace App\Models;

use App\Services\FileStorageService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Contract extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'client_id', 'project_id', 'offer_id',
        'start_date', 'end_date',
        'type', 'amount', 'include_tax', 'contract_file', 'status',
    ];

    public const TYPES = [
        'maintenance'    => 'صيانة',
        'supply_install' => 'توريد وتركيب',
        'marketing'      => 'تسويق',
        'software'       => 'برمجة',
        'data_entry'     => 'ادخال بيانات',
        'call_center'    => 'كول سنتر',
    ];

    public const STATUSES = ['draft', 'active', 'suspended', 'completed', 'cancelled'];

    protected $casts = [
        'start_date'  => 'date',
        'end_date'    => 'date',
        'amount'      => 'decimal:2',
        'include_tax' => 'boolean',
    ];

    /** Human readable size of the attached contract file (used by the show view). */
    public function getContractFileSizeAttribute(): ?string
    {
        $location = app(FileStorageService::class)->locate($this->contract_file);
        if (! $location) {
            return null;
        }

        $bytes = Storage::disk($location[0])->size($location[1]);

        return $bytes >= 1048576 ? round($bytes / 1048576, 1) . ' MB' : round($bytes / 1024, 1) . ' KB';
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function offer()
    {
        return $this->belongsTo(Offer::class);
    }

    public function items()
    {
        return $this->hasMany(ContractItem::class)->orderBy('sort_order');
    }

    public function payments()
    {
        return $this->hasMany(ContractPayment::class)->orderBy('due_date')->orderBy('id');
    }
}
