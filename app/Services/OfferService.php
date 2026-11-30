<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Offer;
use App\Models\OfferFollowup;
use App\Models\Project;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class OfferService
{
    public function __construct(private FileStorageService $files)
    {
    }

    public function create(array $data, ?UploadedFile $attachment = null): Offer
    {
        $this->assertProjectBelongsToClient($data['client_id'] ?? null, $data['project_id'] ?? null);

        $path = $attachment ? $this->files->store($attachment, 'offer_attachments') : null;

        try {
            return DB::transaction(fn () => Offer::create(array_merge(
                $this->only($data, ['client_id', 'project_id', 'start_date', 'end_date', 'details', 'amount', 'include_tax', 'description', 'status']),
                ['attachment' => $path]
            )));
        } catch (\Throwable $e) {
            $this->files->delete($path);
            throw $e;
        }
    }

    public function update(Offer $offer, array $data): Offer
    {
        $this->assertProjectBelongsToClient($data['client_id'] ?? $offer->client_id, $data['project_id'] ?? null);

        $offer->update($this->only($data, ['client_id', 'project_id', 'start_date', 'end_date', 'status', 'amount', 'description']));

        return $offer;
    }

    /**
     * Moves an offer to a new pipeline status, persisting only the fields
     * relevant to that status and clearing stale ones.
     */
    public function changeStatus(Offer $offer, array $data, ?UploadedFile $contractFile = null): Offer
    {
        $status = $data['status'];
        $path   = ($status === Offer::STATUS_SIGNED && $contractFile)
            ? $this->files->store($contractFile, 'offer_contracts')
            : null;

        try {
            DB::transaction(function () use ($offer, $data, $status, $path) {
                $offer->update([
                    'status'        => $status,
                    'notes'         => $data['notes'] ?? null,
                    'contract_date' => $status === Offer::STATUS_APPROVED ? ($data['contract_date'] ?? null) : $offer->contract_date,
                    'waiting_date'  => $status === Offer::STATUS_PENDING ? ($data['waiting_date'] ?? null) : null,
                    'contract_file' => $path ?? $offer->contract_file,
                    'close_reason'  => $status === Offer::STATUS_CLOSED ? ($data['close_reason'] ?? null) : null,
                    'reject_reason' => $status === Offer::STATUS_REJECTED ? ($data['reject_reason'] ?? null) : null,
                ]);
            });
        } catch (\Throwable $e) {
            $this->files->delete($path);
            throw $e;
        }

        return $offer;
    }

    public function addFollowup(Offer $offer, array $data, int $userId): OfferFollowup
    {
        return $offer->followups()->create([
            'follow_up_date' => $data['follow_up_date'],
            'type'           => $data['type'],
            'description'    => $data['description'] ?? null,
            'user_id'        => $userId,
        ]);
    }

    public function delete(Offer $offer): void
    {
        if ($offer->contracts()->exists()) {
            throw new BusinessRuleException('لا يمكن حذف عرض مرتبط بعقد.');
        }

        DB::transaction(fn () => $offer->delete());
    }

    /** One grouped query for the index counters. */
    public function statusCounts(): array
    {
        $counts = Offer::query()->select('status', DB::raw('COUNT(*) AS c'))->groupBy('status')->pluck('c', 'status');

        return [
            'total'    => (int) $counts->sum(),
            'new'      => (int) ($counts[Offer::STATUS_NEW] ?? 0),
            'rejected' => (int) ($counts[Offer::STATUS_REJECTED] ?? 0),
            'closed'   => (int) ($counts[Offer::STATUS_CLOSED] ?? 0),
        ];
    }

    private function assertProjectBelongsToClient($clientId, $projectId): void
    {
        if ($projectId && ! Project::whereKey($projectId)->where('client_id', $clientId)->exists()) {
            throw new BusinessRuleException('المشروع المحدد لا يخص هذا العميل.', 'project_id');
        }
    }

    private function only(array $data, array $keys): array
    {
        return array_intersect_key($data, array_flip($keys));
    }
}
