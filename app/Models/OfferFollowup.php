<?php

namespace App\Models;

use App\User;
use Illuminate\Database\Eloquent\Model;

class OfferFollowup extends Model
{
    protected $table = 'offer_followups';

    protected $fillable = ['offer_id', 'follow_up_date', 'type', 'description', 'user_id'];

    protected $casts = ['follow_up_date' => 'date'];

    public function offer()
    {
        return $this->belongsTo(Offer::class, 'offer_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function client()
    {
        return $this->hasOneThrough(Client::class, Offer::class, 'id', 'id', 'offer_id', 'client_id');
    }
}
