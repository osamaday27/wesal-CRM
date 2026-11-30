<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Contract;
use App\Models\ContractPayment;
use App\Models\Offer;
use App\Models\Project;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class ContractService
{
    public function __construct(private FileStorageService $files)
    {
    }

    /**
     * Creates or updates a contract together with its items and payments atomically.
     */
    public function save(?Contract $contract, array $data, array $items, array $payments, ?UploadedFile $file = null): Contract
    {
        $this->assertConsistentRelations($data);
        $this->assertPaymentsWithinTotal((float) $data['amount'], $payments);

        $path = $file ? $this->files->store($file, 'contracts') : null;

        try {
            return DB::transaction(function () use ($contract, $data, $items, $payments, $path) {
                $attributes = array_intersect_key($data, array_flip([
                    'client_id', 'project_id', 'offer_id', 'type', 'start_date', 'end_date', 'amount', 'include_tax', 'status',
                ]));

                if ($contract) {
                    $contract = Contract::query()->lockForUpdate()->findOrFail($contract->id);
                    $contract->fill($attributes);
                } else {
                    $contract = new Contract($attributes);
                }

                if ($path) {
                    $contract->contract_file = $path;
                }
                $contract->save();

                $contract->items()->delete();
                $contract->items()->createMany(collect($items)->values()->map(fn ($it, $i) => [
                    'title'      => $it['title'] ?? '',
                    'body'       => $it['body'] ?? null,
                    'sort_order' => $i,
                ])->filter(fn ($it) => $it['title'] !== '' || $it['body'])->all());

                $contract->payments()->delete();
                $contract->payments()->createMany(collect($payments)->map(fn ($p) => [
                    'payment_type' => $p['payment_type'],
                    'title'        => $p['title'] ?? null,
                    'stage'        => ($p['stage'] ?? null) ?: null,
                    'condition'    => $p['condition'] ?? 'date',
                    'due_date'     => ($p['due_date'] ?? null) ?: null,
                    'amount'       => $p['amount'] ?? 0,
                    'include_tax'  => (bool) ($p['include_tax'] ?? false),
                    'is_paid'      => (bool) ($p['is_paid'] ?? false),
                    'notes'        => $p['notes'] ?? null,
                ])->all());

                return $contract->load(['items', 'payments']);
            });
        } catch (\Throwable $e) {
            $this->files->delete($path);
            throw $e;
        }
    }

    public function markPaymentPaid(Contract $contract, int $paymentId): ContractPayment
    {
        return DB::transaction(function () use ($contract, $paymentId) {
            $payment = $contract->payments()->lockForUpdate()->findOrFail($paymentId);
            $payment->update(['is_paid' => true]);

            return $payment;
        });
    }

    public function delete(Contract $contract): void
    {
        DB::transaction(fn () => $contract->delete());
    }

    private function assertConsistentRelations(array $data): void
    {
        if (! empty($data['project_id']) && ! Project::whereKey($data['project_id'])->where('client_id', $data['client_id'])->exists()) {
            throw new BusinessRuleException('المشروع المحدد لا يخص هذا العميل.', 'project_id');
        }

        if (! empty($data['offer_id']) && ! Offer::whereKey($data['offer_id'])->where('client_id', $data['client_id'])->exists()) {
            throw new BusinessRuleException('العرض المحدد لا يخص هذا العميل.', 'offer_id');
        }
    }

    private function assertPaymentsWithinTotal(float $total, array $payments): void
    {
        $sum = round(array_sum(array_map(fn ($p) => (float) ($p['amount'] ?? 0), $payments)), 2);

        if ($sum > round($total, 2)) {
            throw new BusinessRuleException("مجموع الدفعات ({$sum}) يتجاوز إجمالي العقد ({$total}).", 'payments');
        }
    }
}
