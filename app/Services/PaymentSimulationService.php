<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\ResumeVersion;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\UnprocessableEntityHttpException;

class PaymentSimulationService
{
    public const AMOUNT = 1000;
    public const CURRENCY = 'XOF';

    private const SCENARIOS = ['succeeded', 'failed', 'cancelled', 'pending'];

    /**
     * Change a pending simulated payment using a server-selected outcome.
     *
     * @throws ConflictHttpException
     */
    public function simulate(Payment $payment, string $scenario): Payment
    {
        if (!app()->environment(['local', 'testing'])) {
            throw new NotFoundHttpException();
        }

        if (!in_array($scenario, self::SCENARIOS, true)) {
            throw new UnprocessableEntityHttpException('Unknown payment simulation scenario.');
        }

        return DB::connection($payment->getConnectionName())->transaction(function () use ($payment, $scenario): Payment {
            $lockedPayment = Payment::query()
                ->whereKey($payment->getKey())
                ->lockForUpdate()
                ->first();

            if (!$lockedPayment) {
                throw (new ModelNotFoundException())->setModel(Payment::class, [$payment->getKey()]);
            }

            $version = ResumeVersion::query()
                ->whereKey($lockedPayment->resume_version_id)
                ->lockForUpdate()
                ->first();

            abort_unless(
                $version
                    && $version->resume_id === $lockedPayment->resume_id
                    && $version->resume?->user_id === $lockedPayment->user_id,
                403,
                'Payment, version, resume, and owner do not match.'
            );

            abort_unless(
                (float) $lockedPayment->amount === (float) self::AMOUNT
                    && $lockedPayment->currency === self::CURRENCY,
                422,
                'Payment amount or currency is invalid.'
            );

            if ($lockedPayment->status === 'paid') {
                // Successful simulation retries are idempotent; other outcomes
                // can never reverse a confirmed payment.
                return $lockedPayment;
            }

            if ($lockedPayment->status !== 'pending') {
                // Failed and cancelled attempts are terminal; retry means creating
                // a new attempt, never rewriting the old record.
                return $lockedPayment;
            }

            if ($scenario === 'succeeded') {
                $anotherPaidPaymentExists = Payment::query()
                    ->where('resume_version_id', $version->id)
                    ->where('status', 'paid')
                    ->where('id', '<>', $lockedPayment->id)
                    ->exists();

                if ($anotherPaidPaymentExists) {
                    throw new ConflictHttpException('This resume version has already been paid.');
                }
            }

            $status = match ($scenario) {
                'succeeded' => 'paid',
                'failed' => 'failed',
                'cancelled' => 'cancelled',
                default => 'pending',
            };

            $lockedPayment->forceFill([
                'status' => $status,
                'transaction_id' => $status === 'paid'
                    ? 'SIM-' . Str::upper(Str::random(24))
                    : $lockedPayment->transaction_id,
                'paid_at' => $status === 'paid' ? now() : null,
            ])->save();

            return $lockedPayment->fresh();
        }, 3);
    }
}
