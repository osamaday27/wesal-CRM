<?php

namespace Tests\Feature;

use App\Http\Livewire\Offers\Create as OfferCreate;
use App\Http\Livewire\Offers\Followup;
use App\Http\Livewire\Offers\Index as OfferIndex;
use App\Http\Livewire\Offers\OfferStatus;
use App\Http\Livewire\Projects\Create as ProjectCreate;
use App\Models\Offer;
use App\Models\Project;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ProjectOfferFlowTest extends TestCase
{
    public function test_project_create_clears_programming_fields_for_non_programming_types(): void
    {
        $client = $this->makeClient();
        $this->actingAs($this->userWith(['project-create']));

        Livewire::test(ProjectCreate::class)
            ->set('name', 'CRM Rollout')
            ->set('description', 'Rollout of CRM')
            ->set('details', 'Full details here')
            ->set('status', 'new')
            ->set('country_id', $this->makeCountry()->id)
            ->set('client_id', $client->id)
            ->set('project_type', 'crm')
            ->set('programming_type', 'web')
            ->set('phase', 'design')
            ->set('start_date', '2026-01-01')
            ->set('end_date', '2026-06-01')
            ->set('priority', 'high')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('projects.index'));

        $project = Project::firstWhere('name', 'CRM Rollout');
        $this->assertNull($project->programming_type);
        $this->assertNull($project->phase);
    }

    public function test_offer_create_stores_attachment_privately(): void
    {
        Storage::fake('local');
        $client  = $this->makeClient();
        $project = $this->makeProject($client);
        $this->actingAs($this->userWith(['offer-create']));

        Livewire::test(OfferCreate::class)
            ->set('client_id', $client->id)
            ->set('project_id', $project->id)
            ->set('start_date', '2026-01-01')
            ->set('end_date', '2026-01-31')
            ->set('details', 'Offer details')
            ->set('amount', 5000)
            ->set('description', 'Offer description')
            ->set('status', Offer::STATUS_NEW)
            ->set('attachment', UploadedFile::fake()->create('offer.pdf', 100, 'application/pdf'))
            ->call('store')
            ->assertHasNoErrors()
            ->assertRedirect(route('offers.index'));

        $offer = Offer::firstOrFail();
        Storage::disk('local')->assertExists($offer->attachment);
    }

    public function test_offer_cannot_reference_another_clients_project(): void
    {
        $client = $this->makeClient();
        $foreignProject = $this->makeProject($this->makeClient());
        $this->actingAs($this->userWith(['offer-create']));

        Livewire::test(OfferCreate::class)
            ->set('client_id', $client->id)
            ->set('project_id', $foreignProject->id)
            ->set('start_date', '2026-01-01')
            ->set('end_date', '2026-01-31')
            ->set('details', 'Offer details')
            ->set('amount', 5000)
            ->set('description', 'Offer description')
            ->set('status', Offer::STATUS_NEW)
            ->call('store')
            ->assertHasErrors(['project_id']);

        $this->assertSame(0, Offer::count());
    }

    public function test_status_change_requires_reason_and_clears_stale_fields(): void
    {
        $offer = $this->makeOffer($this->makeClient(), null, ['waiting_date' => '2026-03-01', 'status' => Offer::STATUS_PENDING]);
        $this->actingAs($this->userWith(['offer-status']));

        Livewire::test(OfferStatus::class, ['offer' => $offer])
            ->set('status', Offer::STATUS_REJECTED)
            ->call('save')
            ->assertHasErrors(['reject_reason']);

        Livewire::test(OfferStatus::class, ['offer' => $offer])
            ->set('status', Offer::STATUS_REJECTED)
            ->set('reject_reason', 'Price too high')
            ->call('save')
            ->assertHasNoErrors();

        $offer->refresh();
        $this->assertSame(Offer::STATUS_REJECTED, $offer->status);
        $this->assertSame('Price too high', $offer->reject_reason);
        $this->assertNull($offer->waiting_date);
    }

    public function test_status_change_is_forbidden_without_permission(): void
    {
        $offer = $this->makeOffer($this->makeClient());
        $this->actingAs($this->userWith(['offer-list']));

        Livewire::test(OfferStatus::class, ['offer' => $offer])->assertForbidden();
    }

    public function test_followup_requires_followup_permission(): void
    {
        $offer = $this->makeOffer($this->makeClient());

        $this->actingAs($this->userWith(['offer-show']));
        Livewire::test(Followup::class, ['offerId' => $offer->id])
            ->set('follow_up_date', '2026-01-05')->set('type', 'call')
            ->call('saveFollowup')
            ->assertForbidden();

        $this->actingAs($this->userWith(['offer-show', 'offer-followup']));
        Livewire::test(Followup::class, ['offerId' => $offer->id])
            ->set('follow_up_date', '2026-01-05')->set('type', 'call')->set('description', 'Called client')
            ->call('saveFollowup')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('offer_followups', ['offer_id' => $offer->id, 'type' => 'call']);
    }

    public function test_offer_with_contract_cannot_be_deleted(): void
    {
        $client = $this->makeClient();
        $offer  = $this->makeOffer($client);
        $this->makeContract($client, ['offer_id' => $offer->id]);
        $this->actingAs($this->userWith(['offer-list', 'offer-delete']));

        Livewire::test(OfferIndex::class)->set('deleteId', $offer->id)->call('delete');

        $this->assertNotSoftDeleted($offer);
    }
}
