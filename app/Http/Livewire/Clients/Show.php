<?php

namespace App\Http\Livewire\Clients;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Models\Client;
use App\Models\Offer;
use App\Models\Project;
use App\Models\Transaction;
use App\Services\ClientService;
use Livewire\Component;
use Livewire\WithPagination;

class Show extends Component
{
    use WithPagination, InteractsWithServices;

    protected $paginationTheme = 'bootstrap';

    public Client $client;
    public string $tab = 'overview';

    public $projectSearch = '';
    public $offerSearch   = '';
    public $trxSearch     = '';

    public array $stats = [];

    public function mount(Client $client, ClientService $service): void
    {
        $this->authorize('view', $client);
        $this->client = $client;
        $this->stats  = $service->stats($client);
    }

    public function setTab($tab): void
    {
        $this->tab = in_array($tab, ['overview', 'projects', 'offers', 'transactions'], true) ? $tab : 'overview';
        $this->resetPage();
    }

    public function render()
    {
        $projects = Project::where('client_id', $this->client->id)
            ->when($this->projectSearch, function ($q) {
                $term = "%{$this->projectSearch}%";
                $q->where(fn ($w) => $w->where('name', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('project_type', 'like', $term)
                    ->orWhere('status', 'like', $term));
            })
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'projects_page');

        $offers = Offer::with('project:id,name')
            ->where('client_id', $this->client->id)
            ->when($this->offerSearch, function ($q) {
                $term = "%{$this->offerSearch}%";
                $q->where(fn ($w) => $w->where('status', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('details', 'like', $term));
            })
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'offers_page');

        $transactions = Transaction::with(['fromAccount:id,name', 'toAccount:id,name', 'item:id,name'])
            ->where('client_id', $this->client->id)
            ->when($this->trxSearch, function ($q) {
                $term = "%{$this->trxSearch}%";
                $q->where(fn ($w) => $w->where('notes', 'like', $term)
                    ->orWhere('collection_type', 'like', $term)
                    ->orWhere('type', 'like', $term));
            })
            ->orderByDesc('id')
            ->paginate(10, ['*'], 'trx_page');

        return view('livewire.clients.show', compact('projects', 'offers', 'transactions'));
    }
}
