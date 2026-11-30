<?php

namespace App\Http\Livewire\Contracts\Concerns;

use App\Http\Requests\Crm\ContractRequest;
use App\Models\Contract;
use App\Models\Offer;
use App\Models\Project;
use App\Services\ContractService;

/**
 * Shared state & behaviour for the contract create/edit forms.
 */
trait ContractForm
{
    public $client_id;
    public $project_id;
    public $offer_id;
    public $type = 'software';
    public $start_date;
    public $end_date;
    public $amount;
    public $include_tax = false;
    public $contract_file;
    public $status = 'draft';

    public $items = [];
    public $payments = [];

    protected function rules(): array
    {
        return ContractRequest::ruleset();
    }

    protected function messages(): array
    {
        return ContractRequest::messageset();
    }

    protected function fillFromContract(Contract $contract): void
    {
        $contract->loadMissing(['items', 'payments']);

        $this->client_id   = $contract->client_id;
        $this->project_id  = $contract->project_id;
        $this->offer_id    = $contract->offer_id;
        $this->type        = $contract->type;
        $this->start_date  = $contract->start_date?->format('Y-m-d');
        $this->end_date    = $contract->end_date?->format('Y-m-d');
        $this->amount      = $contract->amount;
        $this->include_tax = (bool) $contract->include_tax;
        $this->status      = $contract->status;

        $this->items = $contract->items->map(fn ($it) => [
            'title'      => $it->title,
            'body'       => $it->body,
            'sort_order' => (int) $it->sort_order,
        ])->values()->all();

        $this->payments = $contract->payments->map(fn ($p) => [
            'payment_type' => $p->payment_type,
            'title'        => $p->title,
            'stage'        => $p->stage,
            'condition'    => $p->condition,
            'due_date'     => $p->due_date?->format('Y-m-d'),
            'amount'       => $p->amount,
            'include_tax'  => (bool) $p->include_tax,
            'is_paid'      => (bool) $p->is_paid,
            'notes'        => $p->notes,
        ])->values()->all();
    }

    public function updatedClientId(): void
    {
        $this->project_id = null;
        $this->offer_id   = null;
    }

    public function updatedProjectId(): void
    {
        $this->offer_id = null;
    }

    public function addItem(): void
    {
        $this->items[] = ['title' => '', 'body' => '', 'sort_order' => count($this->items)];
    }

    public function removeItem($index): void
    {
        unset($this->items[(int) $index]);
        $this->items = array_values($this->items);
    }

    public function addPayment($type = 'milestone'): void
    {
        $this->payments[] = [
            'payment_type' => in_array($type, ['milestone', 'monthly'], true) ? $type : 'milestone',
            'title'        => '',
            'stage'        => null,
            'condition'    => 'date',
            'due_date'     => null,
            'amount'       => null,
            'include_tax'  => false,
            'is_paid'      => false,
            'notes'        => null,
        ];
    }

    public function removePayment($index): void
    {
        unset($this->payments[(int) $index]);
        $this->payments = array_values($this->payments);
    }

    protected function persist(ContractService $service, ?Contract $contract): ?Contract
    {
        $data = $this->validate();

        return $this->attempt(fn () => $service->save(
            $contract,
            $data,
            $data['items'] ?? [],
            $data['payments'] ?? [],
            $this->contract_file ?: null
        ));
    }

    /** Dependent dropdown data (projects of the client, offers of the project). */
    protected function formOptions(): array
    {
        return [
            'clients'  => $this->lookups()->clients()->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->all(),
            'projects' => $this->client_id
                ? Project::where('client_id', $this->client_id)->orderBy('name')->get(['id', 'name'])->toArray()
                : [],
            'offers'   => $this->project_id
                ? Offer::where('project_id', $this->project_id)->orderByDesc('id')->get(['id', 'start_date'])
                    ->map(fn ($o) => ['id' => $o->id, 'start_date' => $o->start_date?->format('Y-m-d')])->all()
                : [],
        ];
    }
}
