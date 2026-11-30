<?php

namespace App\Http\Livewire\Clients;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Models\Client;
use App\Services\ClientService;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination, InteractsWithServices;

    protected $paginationTheme = 'bootstrap';

    public $search = '';
    public $confirmingId = null;

    public $totalClients, $newClients, $inProgressClients, $activeClients, $closedClients;

    protected $listeners = [
        'clientDeleted'         => '$refresh',
        'deleteClientConfirmed' => 'deleteClient',
    ];

    public function mount(ClientService $service): void
    {
        $this->authorize('viewAny', Client::class);
        $this->calcStats($service);
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    private function calcStats(ClientService $service): void
    {
        $s = $service->statusCounts();
        $this->totalClients      = $s['total'];
        $this->newClients        = $s['new'];
        $this->inProgressClients = $s['in_progress'];
        $this->activeClients     = $s['active'];
        $this->closedClients     = $s['closed'];
    }

    public function confirmDelete($id): void
    {
        $this->authorize('delete', Client::class);
        $this->confirmingId = (int) $id;
        $this->dispatchBrowserEvent('showDeleteConfirm');
    }

    public function deleteClient(ClientService $service): void
    {
        if (! $this->confirmingId) {
            return;
        }

        $client = Client::findOrFail($this->confirmingId);
        $this->authorize('delete', $client);

        $this->attempt(function () use ($service, $client) {
            $service->delete($client);
            session()->flash('success', 'تم حذف العميل بنجاح');
        });

        $this->confirmingId = null;
        $this->calcStats($service);
        $this->emit('clientDeleted');
        $this->dispatchBrowserEvent('hideDeleteConfirm');
    }

    public function render()
    {
        $clients = Client::query()
            ->with('country:id,name')
            ->when(trim($this->search) !== '', function ($q) {
                $s = '%' . trim($this->search) . '%';
                $q->where(fn ($qq) => $qq->where('name', 'like', $s)
                    ->orWhere('email', 'like', $s)
                    ->orWhere('phone', 'like', $s));
            })
            ->latest()
            ->paginate(10);

        return view('livewire.clients.index', compact('clients'));
    }
}
