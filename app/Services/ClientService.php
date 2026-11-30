<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Client;
use App\Models\Offer;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class ClientService
{
    /** @param array<int,array<string,mixed>> $rows */
    public function createMany(array $rows): array
    {
        return DB::transaction(fn () => array_map(fn ($row) => $this->create($row), $rows));
    }

    public function create(array $data): Client
    {
        return Client::create($this->only($data));
    }

    public function update(Client $client, array $data): Client
    {
        $client->update($this->only($data));

        return $client;
    }

    /**
     * Clients with contracts or financial history cannot be deleted
     * (the FK would cascade and silently destroy financial records).
     */
    public function delete(Client $client): void
    {
        if ($client->contracts()->exists() || $client->transactions()->exists()) {
            throw new BusinessRuleException('لا يمكن حذف عميل مرتبط بعقود أو حركات مالية.');
        }

        DB::transaction(fn () => $client->delete());
    }

    /** Aggregated client statistics in a single query each. */
    public function stats(Client $client): array
    {
        $offers = Offer::query()
            ->where('client_id', $client->id)
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw('SUM(CASE WHEN status IN (' . $this->placeholders(Offer::OPEN_STATUSES) . ') THEN 1 ELSE 0 END) AS open_count', Offer::OPEN_STATUSES)
            ->selectRaw("SUM(CASE WHEN status IN ('closed','rejected') THEN 1 ELSE 0 END) AS closed_count")
            ->first();

        return [
            'projects'        => $client->projects()->count(),
            'offers'          => (int) ($offers->total ?? 0),
            'offers_open'     => (int) ($offers->open_count ?? 0),
            'offers_closed'   => (int) ($offers->closed_count ?? 0),
            'collections_sum' => (float) Transaction::query()
                ->where('client_id', $client->id)
                ->where('type', Transaction::TYPE_COLLECTION)
                ->sum('amount'),
        ];
    }

    /** Dashboard counters for the clients index (one grouped query). */
    public function statusCounts(): array
    {
        $counts = Client::query()->select('status', DB::raw('COUNT(*) AS c'))->groupBy('status')->pluck('c', 'status');

        return [
            'total'       => (int) $counts->sum(),
            'new'         => (int) ($counts['new'] ?? 0),
            'in_progress' => (int) ($counts['in_progress'] ?? 0),
            'active'      => (int) ($counts['active'] ?? 0),
            'closed'      => (int) ($counts['closed'] ?? 0),
        ];
    }

    private function only(array $data): array
    {
        return array_intersect_key($data, array_flip((new Client)->getFillable()));
    }

    private function placeholders(array $values): string
    {
        return implode(',', array_fill(0, count($values), '?'));
    }
}
