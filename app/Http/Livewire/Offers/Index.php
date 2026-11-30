<?php

namespace App\Http\Livewire\Offers;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Models\Offer;
use App\Services\OfferService;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination, InteractsWithServices;

    protected $paginationTheme = 'bootstrap';

    public $totalOffers = 0;
    public $newOffers = 0;
    public $rejectedOffers = 0;
    public $closedOffers = 0;

    public $deleteId = null;

    public function mount(OfferService $service): void
    {
        $this->authorize('viewAny', Offer::class);
        $this->refreshData($service);
    }

    public function refreshData(OfferService $service): void
    {
        $c = $service->statusCounts();
        $this->totalOffers    = $c['total'];
        $this->newOffers      = $c['new'];
        $this->rejectedOffers = $c['rejected'];
        $this->closedOffers   = $c['closed'];
    }

    public function confirmDelete($id): void
    {
        $this->authorize('delete', Offer::class);
        $this->deleteId = (int) $id;
        $this->dispatchBrowserEvent('open-delete-modal');
    }

    public function delete(OfferService $service): void
    {
        $this->dispatchBrowserEvent('close-delete-modal');

        $offer = $this->deleteId ? Offer::find($this->deleteId) : null;
        $this->deleteId = null;

        if (! $offer) {
            session()->flash('error', 'العرض غير موجود.');

            return;
        }

        $this->authorize('delete', $offer);

        $this->attempt(function () use ($service, $offer) {
            $service->delete($offer);
            session()->flash('success', 'تم حذف العرض بنجاح.');
        });

        $this->refreshData($service);
    }

    public function render()
    {
        return view('livewire.offers.index', [
            'offers' => Offer::with(['client:id,name', 'project:id,name', 'latestFollowup.user:id,name'])
                ->latest()
                ->paginate(15),
        ]);
    }
}
