<?php

namespace Tests\Feature;

use App\Http\Livewire\Clients\Create;
use App\Http\Livewire\Clients\Edit;
use App\Http\Livewire\Clients\Index;
use App\Models\Client;
use App\Models\Transaction;
use Livewire\Livewire;
use Tests\TestCase;

class ClientFlowTest extends TestCase
{
    private function row(array $overrides = []): array
    {
        return array_merge([
            'type' => 'full', 'name' => 'Acme Corp', 'email' => 'acme@example.com', 'phone' => '0101234567',
            'status' => 'new', 'address' => '1 Main St', 'country_id' => $this->makeCountry()->id, 'job' => 'Retail',
            'contact_name' => 'Ali', 'contact_job' => 'CEO', 'contact_phone' => '0109999999',
            'contact_email' => 'ali@example.com', 'is_main_contact' => true,
        ], $overrides);
    }

    public function test_user_can_create_multiple_clients_atomically(): void
    {
        $this->actingAs($this->userWith(['client-create']));

        Livewire::test(Create::class)
            ->set('clients', [$this->row(), $this->row(['name' => 'Beta LLC', 'email' => 'beta@example.com'])])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('clients', ['email' => 'acme@example.com']);
        $this->assertDatabaseHas('clients', ['email' => 'beta@example.com']);
    }

    public function test_validation_rejects_duplicate_and_invalid_rows(): void
    {
        $this->actingAs($this->userWith(['client-create']));
        $this->makeClient(['email' => 'taken@example.com']);

        Livewire::test(Create::class)
            ->set('clients', [$this->row(['email' => 'taken@example.com']), $this->row(['name' => 'x', 'status' => 'bogus'])])
            ->call('save')
            ->assertHasErrors(['clients.0.email', 'clients.1.name', 'clients.1.status']);

        $this->assertSame(1, Client::count());
    }

    public function test_create_component_requires_permission(): void
    {
        $this->actingAs($this->userWith(['client-list']));

        Livewire::test(Create::class)->assertForbidden();
    }

    public function test_user_can_update_client(): void
    {
        $client = $this->makeClient();
        $this->actingAs($this->userWith(['client-edit']));

        Livewire::test(Edit::class, ['clientId' => $client->id])
            ->set('name', 'Renamed Client')
            ->call('update')
            ->assertHasNoErrors()
            ->assertRedirect(route('clients.index'));

        $this->assertSame('Renamed Client', $client->fresh()->name);
    }

    public function test_list_only_user_cannot_delete_client_via_livewire_idor(): void
    {
        $client = $this->makeClient();
        $this->actingAs($this->userWith(['client-list']));

        Livewire::test(Index::class)->call('confirmDelete', $client->id)->assertForbidden();
        Livewire::test(Index::class)->set('confirmingId', $client->id)->call('deleteClient')->assertForbidden();

        $this->assertModelExists($client);
    }

    public function test_client_with_financial_history_cannot_be_deleted(): void
    {
        $client = $this->makeClient();
        $from = $this->makeAccount(100);
        $to   = $this->makeAccount();
        Transaction::create([
            'type' => Transaction::TYPE_COLLECTION, 'amount' => 10, 'from_account_id' => $from->id, 'to_account_id' => $to->id,
            'item_id' => $this->makeItem('إيراد')->id, 'client_id' => $client->id, 'transaction_date' => '2026-01-01', 'user_add' => '1',
        ]);

        $this->actingAs($this->userWith(['client-list', 'client-delete']));

        Livewire::test(Index::class)->set('confirmingId', $client->id)->call('deleteClient');

        $this->assertModelExists($client);
    }

    public function test_deletable_client_is_removed_and_search_works(): void
    {
        $keep = $this->makeClient(['name' => 'Searchable Name']);
        $gone = $this->makeClient(['name' => 'Disposable']);
        $this->actingAs($this->userWith(['client-list', 'client-delete']));

        Livewire::test(Index::class)
            ->set('confirmingId', $gone->id)->call('deleteClient')
            ->set('search', 'Searchable')
            ->assertSee('Searchable Name')
            ->assertDontSee('Disposable');

        $this->assertModelMissing($gone);
        $this->assertModelExists($keep);
    }

    public function test_client_name_is_html_escaped_in_list(): void
    {
        $this->makeClient(['name' => '<script>alert(1)</script>']);
        $this->actingAs($this->userWith(['client-list']));

        Livewire::test(Index::class)
            ->assertDontSeeHtml('<script>alert(1)</script>')
            ->assertSeeHtml('&lt;script&gt;alert(1)&lt;/script&gt;');
    }
}
