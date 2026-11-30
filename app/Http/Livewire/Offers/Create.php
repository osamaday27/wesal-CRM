<?php

namespace App\Http\Livewire\Offers;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Http\Requests\Crm\OfferRequest;
use App\Models\Offer;
use App\Models\Project;
use App\Services\OfferService;
use Livewire\Component;
use Livewire\WithFileUploads;

class Create extends Component
{
    use WithFileUploads, InteractsWithServices;

    public $client_id;
    public $project_id;
    public $start_date;
    public $end_date;
    public $details;
    public $amount;
    public $include_tax = false;
    public $description;
    public $status = Offer::STATUS_NEW;
    public $attachment;

    protected function rules(): array
    {
        return OfferRequest::ruleset(['mode' => 'create']);
    }

    protected function messages(): array
    {
        return OfferRequest::messageset();
    }

    public function mount(): void
    {
        $this->authorize('create', Offer::class);
    }

    public function updatedClientId(): void
    {
        $this->project_id = null;
    }

    public function store(OfferService $service)
    {
        $this->authorize('create', Offer::class);
        $data = $this->validate();

        $offer = $this->attempt(fn () => $service->create($data, $this->attachment ?: null));
        if (! $offer) {
            return null;
        }

        session()->flash('success', '✅ تم إنشاء العرض بنجاح.');

        return redirect()->route('offers.index');
    }

    public function render()
    {
        return view('livewire.offers.create', [
            'clients'  => $this->lookups()->clients(),
            'projects' => $this->client_id
                ? Project::where('client_id', $this->client_id)->orderBy('name')->get(['id', 'name'])
                : collect(),
        ])->layout('layouts.master');
    }
}
