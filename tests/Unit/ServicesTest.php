<?php

namespace Tests\Unit;

use App\Models\Client;
use App\Models\Offer;
use App\Services\LeaveService;
use App\Services\LookupService;
use App\Services\SalaryService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ServicesTest extends TestCase
{
    public function test_salary_net_calculation(): void
    {
        $s = new SalaryService();
        $this->assertSame(5250.0, $s->net(5000, 500, 250));
        $this->assertSame(0.3, $s->net('0.1', '0.2', null));
    }

    public function test_leave_days_are_inclusive(): void
    {
        $s = app(LeaveService::class);
        $this->assertSame(1, $s->days('2026-01-01', '2026-01-01'));
        $this->assertSame(31, $s->days('2026-01-01', '2026-01-31'));
        $this->assertSame(2, $s->days('2026-02-28', '2026-03-01'));
    }

    public function test_offer_status_labels(): void
    {
        $this->assertSame('جديد', (new Offer(['status' => 'new']))->status_label);
        $this->assertSame('غير معروف', (new Offer(['status' => 'weird']))->status_label);
    }

    public function test_lookups_are_cached_and_invalidated_on_write(): void
    {
        $lookups = app(LookupService::class);
        $this->makeClient(['name' => 'Alpha']);

        $this->assertCount(1, $lookups->clients());

        DB::enableQueryLog();
        $lookups->clients();
        $this->assertCount(0, DB::getQueryLog(), 'second read must be served from cache');
        DB::disableQueryLog();

        Client::create(['name' => 'Beta', 'status' => 'new']);
        $this->assertCount(2, $lookups->clients(), 'cache must be flushed after a write');
    }

    public function test_client_stats_use_aggregate_queries(): void
    {
        $client = $this->makeClient();
        $this->makeOffer($client, null, ['status' => 'new']);
        $this->makeOffer($client, null, ['status' => 'rejected']);
        $this->makeOffer($client, null, ['status' => 'pending']);

        $stats = app(\App\Services\ClientService::class)->stats($client);

        $this->assertSame(3, $stats['offers']);
        $this->assertSame(2, $stats['offers_open']);
        $this->assertSame(1, $stats['offers_closed']);
    }
}
