<?php

namespace App\Http\Livewire\Contracts;

use App\Http\Livewire\Concerns\InteractsWithServices;
use App\Models\Contract;
use App\Models\ContractPayment;
use App\Services\ContractService;
use Livewire\Component;

class Show extends Component
{
    use InteractsWithServices;

    public Contract $contract;

    public function mount(Contract $contract): void
    {
        $this->authorize('view', $contract);
        $this->contract = $contract->load(['client', 'project', 'offer', 'items', 'payments']);
    }

    public function markPaymentPaid(int $paymentId, ContractService $service): void
    {
        $this->authorize('update', $this->contract);

        $service->markPaymentPaid($this->contract, $paymentId);
        $this->contract->load('payments');
        session()->flash('success', 'تم تحديد الدفعة كمدفوعة.');
    }

    public function render()
    {
        return view('livewire.contracts.show', [
            'contract' => $this->contract,
            'types'    => Contract::TYPES,
            'stages'   => ContractPayment::STAGES,
        ])->layout('layouts.master', ['title' => 'عرض عقد']);
    }
}
