<?php

namespace Tests\Feature;

use App\Http\Livewire\Contracts\Create;
use App\Http\Livewire\Contracts\Edit;
use App\Http\Livewire\Contracts\Index;
use App\Http\Livewire\Contracts\Show;
use App\Models\Contract;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ContractFlowTest extends TestCase
{
    private function payment(float $amount, array $o = []): array
    {
        return array_merge([
            'payment_type' => 'milestone', 'title' => 'Stage', 'stage' => 'contract', 'condition' => 'date',
            'due_date' => '2026-02-01', 'amount' => $amount, 'include_tax' => false, 'is_paid' => false, 'notes' => null,
        ], $o);
    }

    private function fill($component, $client)
    {
        return $component
            ->set('client_id', $client->id)
            ->set('type', 'software')
            ->set('start_date', '2026-01-01')
            ->set('end_date', '2026-12-31')
            ->set('amount', 10000)
            ->set('status', 'active');
    }

    public function test_contract_is_created_with_items_and_payments(): void
    {
        Storage::fake('local');
        $client = $this->makeClient();
        $this->actingAs($this->userWith(['contract-create']));

        $this->fill(Livewire::test(Create::class), $client)
            ->set('items', [['title' => 'Scope', 'body' => 'Build CRM', 'sort_order' => 0]])
            ->set('payments', [$this->payment(4000), $this->payment(6000, ['stage' => 'supply'])])
            ->set('contract_file', UploadedFile::fake()->create('c.pdf', 50, 'application/pdf'))
            ->call('save')
            ->assertHasNoErrors();

        $contract = Contract::with(['items', 'payments'])->firstOrFail();
        $this->assertCount(1, $contract->items);
        $this->assertCount(2, $contract->payments);
        Storage::disk('local')->assertExists($contract->contract_file);
    }

    public function test_payments_exceeding_contract_total_are_rejected_atomically(): void
    {
        $client = $this->makeClient();
        $this->actingAs($this->userWith(['contract-create']));

        $this->fill(Livewire::test(Create::class), $client)
            ->set('payments', [$this->payment(8000), $this->payment(5000)])
            ->call('save')
            ->assertHasErrors(['payments']);

        $this->assertSame(0, Contract::count());
    }

    public function test_offer_from_other_client_is_rejected(): void
    {
        $client = $this->makeClient();
        $foreignOffer = $this->makeOffer($this->makeClient());
        $this->actingAs($this->userWith(['contract-create']));

        $this->fill(Livewire::test(Create::class), $client)
            ->set('offer_id', $foreignOffer->id)
            ->call('save')
            ->assertHasErrors(['offer_id']);
    }

    public function test_edit_replaces_items_and_payments(): void
    {
        $client   = $this->makeClient();
        $contract = $this->makeContract($client);
        $contract->items()->create(['title' => 'Old', 'sort_order' => 0]);
        $this->actingAs($this->userWith(['contract-edit']));

        Livewire::test(Edit::class, ['contract' => $contract])
            ->set('items', [['title' => 'New A', 'body' => null], ['title' => 'New B', 'body' => 'x']])
            ->set('payments', [$this->payment(1000)])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('contracts.index'));

        $this->assertSame(['New A', 'New B'], $contract->items()->pluck('title')->all());
        $this->assertSame(1, $contract->payments()->count());
    }

    public function test_marking_payment_paid_requires_edit_permission(): void
    {
        $contract = $this->makeContract($this->makeClient());
        $payment  = $contract->payments()->create($this->payment(500));

        $this->actingAs($this->userWith(['contract-show']));
        Livewire::test(Show::class, ['contract' => $contract])->call('markPaymentPaid', $payment->id)->assertForbidden();
        $this->assertFalse($payment->fresh()->is_paid);

        $this->actingAs($this->userWith(['contract-show', 'contract-edit']));
        Livewire::test(Show::class, ['contract' => $contract])->call('markPaymentPaid', $payment->id);
        $this->assertTrue($payment->fresh()->is_paid);
    }

    public function test_cannot_mark_payment_of_another_contract(): void
    {
        $contractA = $this->makeContract($this->makeClient());
        $contractB = $this->makeContract($this->makeClient());
        $foreign   = $contractB->payments()->create($this->payment(500));
        $this->actingAs($this->userWith(['contract-show', 'contract-edit']));

        try {
            Livewire::test(Show::class, ['contract' => $contractA])->call('markPaymentPaid', $foreign->id);
            $this->fail('Expected the foreign payment lookup to fail.');
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
            // scoped lookup: payment does not belong to this contract
        }

        $this->assertFalse($foreign->fresh()->is_paid);
    }

    public function test_delete_requires_permission_and_soft_deletes(): void
    {
        $contract = $this->makeContract($this->makeClient());

        $this->actingAs($this->userWith(['contract-list']));
        Livewire::test(Index::class)->call('confirmDelete', $contract->id)->assertForbidden();

        $this->actingAs($this->userWith(['contract-list', 'contract-delete']));
        Livewire::test(Index::class)->set('deleteId', $contract->id)->call('deleteConfirmed');

        $this->assertSoftDeleted($contract);
    }

    public function test_contract_file_download_is_authorized(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('contracts/2026/01/file.pdf', '%PDF-1.4 test');
        $contract = $this->makeContract($this->makeClient(), ['contract_file' => 'contracts/2026/01/file.pdf']);

        $this->actingAs($this->userWith(['client-list']))->get(route('contracts.download', $contract))->assertForbidden();
        $this->actingAs($this->userWith(['contract-show']))->get(route('contracts.download', $contract))->assertOk();
    }
}
