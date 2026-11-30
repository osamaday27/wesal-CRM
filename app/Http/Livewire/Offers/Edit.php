<?php

namespace App\Http\Livewire\Offers;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Http\Requests\Crm\OfferRequest;
use App\Models\Offer;
use App\Models\Project;
use App\Services\OfferService;
use Livewire\Component;

class Edit extends Component
{
    use InteractsWithServices;

    public Offer $offer;

    public $client_id;
    public $project_id;
    public $start_date;
    public $end_date;
    public $status;
    public $amount;
    public $description;

    public function mount($id): void
    {
        $this->offer = Offer::findOrFail($id);
        $this->authorize('update', $this->offer);

        $this->client_id   = $this->offer->client_id;
        $this->project_id  = $this->offer->project_id;
        $this->start_date  = $this->offer->start_date?->format('Y-m-d');
        $this->end_date    = $this->offer->end_date?->format('Y-m-d');
        $this->status      = $this->offer->status;
        $this->amount      = $this->offer->amount;
        $this->description = $this->offer->description;
    }

    public function updatedClientId(): void
    {
        $this->project_id = null;
    }

    public function update(OfferService $service)
    {
        $this->authorize('update', $this->offer);

        $rules = array_intersect_key(OfferRequest::ruleset(['mode' => 'update']), array_flip([
            'client_id', 'project_id', 'start_date', 'end_date', 'status', 'amount', 'description',
        ]));
        $data = $this->validate($rules, OfferRequest::messageset());

        if (! $this->attempt(fn () => $service->update($this->offer, $data))) {
            return null;
        }

        session()->flash('success', '✅ تم تعديل العرض بنجاح!');
        $this->emit('offerUpdated');

        return redirect()->route('offers.index');
    }

    public function render()
    {
        return view('livewire.offers.edit', [
            'clients'  => $this->lookups()->clients(),
            'projects' => $this->client_id
                ? Project::where('client_id', $this->client_id)->orderBy('name')->get(['id', 'name'])
                : collect(),
        ]);
    }
}
