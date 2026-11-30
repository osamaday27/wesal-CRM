<?php

namespace App\Http\Livewire\Offers;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Models\Offer;
use App\Services\OfferService;
use Livewire\Component;

class Show extends Component
{
    use InteractsWithServices;

    public ?Offer $offer = null;
    public $offerId;

    public function mount($id): void
    {
        $this->offer = Offer::with(['client', 'project'])->findOrFail($id);
        $this->authorize('view', $this->offer);
        $this->offerId = $this->offer->id;
    }

    /** The id argument is ignored: only the offer loaded in this component can be deleted. */
    public function delete($id = null, ?OfferService $service = null)
    {
        $this->authorize('delete', $this->offer);
        $service ??= app(OfferService::class);

        if (! $this->attempt(fn () => $service->delete($this->offer) ?? true)) {
            return null;
        }

        return redirect()->route('offers.index')->with('success', 'تم حذف العرض بنجاح');
    }

    public function render()
    {
        return view('livewire.offers.show');
    }
}
