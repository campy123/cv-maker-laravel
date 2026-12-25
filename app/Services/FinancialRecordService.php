<?php

namespace App\Services;

use App\Models\FinancialRecord;
use App\Models\Payment;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

class FinancialRecordService
{
    public function __construct(private readonly EligiblePayment $eligiblePayments)
    {
    }

    /**
     * Archive one eligible confirmed payment without retaining operational IDs.
     * Repeated calls for the same source payment return the existing record.
     */
    public function archive(Payment $candidate): FinancialRecord
    {
        $connection = DB::connection($candidate->getConnectionName());

        try {
            return $connection->transaction(function () use ($candidate, $connection): FinancialRecord {
                $payment = Payment::on($connection->getName())
                    ->whereKey($candidate->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $fingerprint = $this->sourceFingerprint((int) $payment->getKey());
                $existing = FinancialRecord::on($connection->getName())
                    ->where('source_fingerprint', $fingerprint)
                    ->first();

                if ($existing) {
                    return $existing;
                }

                $eligible = $this->eligiblePayments->query()
                    ->where('p.id', $payment->getKey())
                    ->exists();

                if (!$eligible) {
                    throw new LogicException('The payment does not satisfy the existing EligiblePayment rules.');
                }

                if ($payment->paid_at === null) {
                    throw new LogicException('A confirmed payment date is required for financial archival.');
                }

                $recordType = $payment->resumeVersion?->source === 'legacy_baseline'
                    ? FinancialRecord::TYPE_LEGACY_BASELINE
                    : FinancialRecord::TYPE_PAYMENT;

                return FinancialRecord::on($connection->getName())->forceCreate([
                    'record_uuid' => (string) Str::uuid(),
                    'source_fingerprint' => $fingerprint,
                    'amount' => $payment->amount,
                    'currency' => $payment->currency,
                    'provider' => $payment->provider,
                    'payment_status' => FinancialRecord::STATUS_PAID,
                    'confirmed_at' => $payment->paid_at,
                    'record_type' => $recordType,
                ]);
            }, 3);
        } catch (QueryException $exception) {
            // The unique fingerprint is the final race-safe idempotency guard.
            $existing = FinancialRecord::query()
                ->where('source_fingerprint', $this->sourceFingerprint((int) $candidate->getKey()))
                ->first();

            if ($existing) {
                return $existing;
            }

            throw $exception;
        }
    }

    private function sourceFingerprint(int $paymentId): string
    {
        $key = (string) config('app.key');

        if ($key === '') {
            throw new LogicException('An application key is required to derive a financial idempotency fingerprint.');
        }

        return hash_hmac('sha256', 'cv-maker:financial-record:payment:v1:' . $paymentId, $key);
    }
}
