<?php

namespace App\Http\Livewire\Clients;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Http\Requests\Crm\ClientRequest;
use App\Models\Client;
use App\Services\ClientService;
use Livewire\Component;

class Create extends Component
{
    use InteractsWithServices;

    public array $clients = [];

    public function mount(): void
    {
        $this->authorize('create', Client::class);
        $this->clients[] = $this->emptyClient();
    }

    private function emptyClient(): array
    {
        return [
            'type'            => 'full',
            'name'            => '',
            'email'           => '',
            'phone'           => '',
            'status'          => 'new',
            'address'         => '',
            'country_id'      => null,
            'job'             => '',
            'contact_name'    => '',
            'contact_job'     => '',
            'contact_phone'   => '',
            'contact_email'   => '',
            'is_main_contact' => false,
        ];
    }

    public function addClient(): void
    {
        $this->clients[] = $this->emptyClient();
    }

    public function removeClient($index): void
    {
        unset($this->clients[(int) $index]);
        $this->clients = array_values($this->clients);
    }

    public function save(ClientService $service): void
    {
        $this->authorize('create', Client::class);

        $rules = ClientRequest::ruleset(['prefix' => 'clients.*.', 'strict' => true]);
        $rules['clients'] = ['required', 'array', 'min:1', 'max:50'];
        $rules['clients.*.email'][] = 'distinct';
        $data = $this->validate($rules, ClientRequest::messageset());

        $service->createMany($data['clients']);

        session()->flash('success', '✅ تم إضافة العميل بنجاح');
        $this->clients = [$this->emptyClient()];
    }

    public function render()
    {
        return view('livewire.clients.create', [
            'countries' => $this->lookups()->countries(),
        ])->layout('layouts.master');
    }
}
