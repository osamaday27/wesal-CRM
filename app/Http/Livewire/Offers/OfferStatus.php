<?php

namespace App\Http\Livewire\Offers;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Http\Requests\Crm\OfferRequest;
use App\Models\Offer;
use App\Services\OfferService;
use Livewire\Component;
use Livewire\WithFileUploads;

class OfferStatus extends Component
{
    use WithFileUploads, InteractsWithServices;

    public Offer $offer;
    public $status;
    public $notes;
    public $contract_date;
    public $waiting_date;
    public $contract_file;
    public $close_reason;
    public $reject_reason;
    public $confirm_close = false;

    protected function rules(): array
    {
        return OfferRequest::statusRules((string) $this->status);
    }

    protected function messages(): array
    {
        return OfferRequest::messageset();
    }

    public function mount(Offer $offer): void
    {
        $this->authorize('changeStatus', $offer);

        $this->offer         = $offer;
        $this->status        = $offer->status;
        $this->notes         = $offer->notes;
        $this->contract_date = $offer->contract_date?->format('Y-m-d');
        $this->waiting_date  = $offer->waiting_date?->format('Y-m-d');
        $this->close_reason  = $offer->close_reason;
        $this->reject_reason = $offer->reject_reason;
    }

    public function save(OfferService $service)
    {
        $this->authorize('changeStatus', $this->offer);
        $data = $this->validate();

        $service->changeStatus($this->offer, $data, $this->contract_file ?: null);

        session()->flash('success', '✅ تم تحديث حالة العرض بنجاح.');

        return redirect()->route('offers.show', $this->offer->id);
    }

    public function render()
    {
        return view('livewire.offers.offer-status');
    }
}
