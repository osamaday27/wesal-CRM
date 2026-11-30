<?php

namespace App\Http\Livewire\Offers;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Http\Requests\Crm\OfferRequest;
use App\Models\Offer;
use App\Models\OfferFollowup;
use App\Services\OfferService;
use Livewire\Component;

class Followup extends Component
{
    use InteractsWithServices;

    public Offer $offer;

    public $follow_up_date;
    public $type;
    public $description;

    public function mount($offerId): void
    {
        $this->offer = Offer::with('client:id,name')->findOrFail($offerId);
        $this->authorize('view', $this->offer);
    }

    public function saveFollowup(OfferService $service): void
    {
        $this->authorize('followup', $this->offer);
        $data = $this->validate(OfferRequest::followupRules());

        $service->addFollowup($this->offer, $data, (int) auth()->id());

        $this->reset(['follow_up_date', 'type', 'description']);
        session()->flash('success', 'تمت إضافة المتابعة بنجاح.');
    }

    public function render()
    {
        return view('livewire.offers.followUp', [
            'followups' => OfferFollowup::where('offer_id', $this->offer->id)
                ->with(['client:clients.id,clients.name', 'user:id,name'])
                ->orderByDesc('follow_up_date')
                ->get(),
        ]);
    }
}
