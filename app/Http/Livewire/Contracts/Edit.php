<?php

namespace App\Http\Livewire\Contracts;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Http\Livewire\Contracts\Concerns\ContractForm;
use App\Models\Contract;
use App\Services\ContractService;
use Livewire\Component;
use Livewire\WithFileUploads;

class Edit extends Component
{
    use WithFileUploads, InteractsWithServices, ContractForm;

    public Contract $contract;

    public function mount(Contract $contract): void
    {
        $this->authorize('update', $contract);
        $this->contract = $contract;
        $this->fillFromContract($contract);
    }

    public function save(ContractService $service)
    {
        $this->authorize('update', $this->contract);

        if (! $this->persist($service, $this->contract)) {
            return null;
        }

        session()->flash('success', 'تم تحديث العقد بنجاح');

        return redirect()->route('contracts.index');
    }

    public function render()
    {
        return view('livewire.contracts.edit', $this->formOptions());
    }
}
