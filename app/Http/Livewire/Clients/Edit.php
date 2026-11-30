<?php

namespace App\Http\Livewire\Clients;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Http\Requests\Crm\ClientRequest;
use App\Models\Client;
use App\Services\ClientService;
use Livewire\Component;

class Edit extends Component
{
    use InteractsWithServices;

    public $clientId;

    public $name, $email, $phone, $status = 'new';
    public $address, $country_id;
    public $contact_name, $contact_job, $job;
    public $contact_phone, $contact_email;
    public $is_primary = false;
    public $is_main_contact = false;

    protected function rules(): array
    {
        return ClientRequest::ruleset(['id' => $this->clientId]);
    }

    protected function messages(): array
    {
        return ClientRequest::messageset();
    }

    public function mount($clientId): void
    {
        $client = Client::findOrFail($clientId);
        $this->authorize('update', $client);

        $this->clientId = $client->id;
        $this->fill($client->only([
            'name', 'email', 'phone', 'status', 'address', 'country_id',
            'contact_name', 'contact_job', 'job', 'contact_phone', 'contact_email',
        ]));
        $this->is_primary      = (bool) $client->is_primary;
        $this->is_main_contact = (bool) $client->is_main_contact;
    }

    public function update(ClientService $service)
    {
        $client = Client::findOrFail($this->clientId);
        $this->authorize('update', $client);

        $service->update($client, $this->validate());

        session()->flash('success', 'تم تحديث بيانات العميل بنجاح ✅');

        return redirect()->route('clients.index');
    }

    public function render()
    {
        return view('livewire.clients.edit', [
            'countries' => $this->lookups()->countries(),
        ]);
    }
}
