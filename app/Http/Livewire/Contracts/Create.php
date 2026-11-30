<?php

namespace App\Http\Livewire\Contracts;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Http\Livewire\Contracts\Concerns\ContractForm;
use App\Models\Contract;
use App\Services\ContractService;
use Livewire\Component;
use Livewire\WithFileUploads;

class Create extends Component
{
    use WithFileUploads, InteractsWithServices, ContractForm;

    public ?int $contractId = null;

    public function mount(?int $contractId = null): void
    {
        if ($contractId) {
            $contract = Contract::findOrFail($contractId);
            $this->authorize('update', $contract);
            $this->contractId = $contract->id;
            $this->fillFromContract($contract);
        } else {
            $this->authorize('create', Contract::class);
        }
    }

    public function save(ContractService $service)
    {
        $contract = $this->contractId ? Contract::findOrFail($this->contractId) : null;
        $this->authorize($contract ? 'update' : 'create', $contract ?? Contract::class);

        $saved = $this->persist($service, $contract);
        if (! $saved) {
            return null;
        }

        session()->flash('success', $contract ? 'تم تحديث العقد بنجاح' : 'تم إنشاء العقد بنجاح');

        return redirect()->route('contracts.show', $saved->id);
    }

    public function render()
    {
        return view('livewire.contracts.create', array_merge($this->formOptions(), [
            'contract' => $this->contractId ? Contract::find($this->contractId) : null,
        ]));
    }
}
