<?php

namespace App\Policies;

use App\Models\Offer;
use App\User;

class OfferPolicy extends PermissionPolicy
{
    protected function prefix(): string
    {
        return 'offer';
    }

    public function followup(User $user, Offer $offer): bool
    {
        return $this->has($user, 'offer-followup', 'offer-edit');
    }

    public function changeStatus(User $user, Offer $offer): bool
    {
        return $this->has($user, 'offer-status', 'offer-edit');
    }
}
