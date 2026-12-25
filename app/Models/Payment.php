<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class Payment extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_PAID = 'paid';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_PAID,
        self::STATUS_FAILED,
        self::STATUS_CANCELLED,
    ];

    /**
     * Fields that can be mass assigned.
     */
    protected $fillable = [
        'user_id',
        'resume_id',
        'resume_version_id',
        'amount',
        'currency',
        'provider',
        'transaction_id',
        'status',
        'paid_at',
    ];

    /**
     * Cast database fields to the correct PHP types.
     */
    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::updating(function (Payment $payment): void {
            if ($payment->isDirty(['user_id', 'resume_id', 'resume_version_id', 'amount', 'currency'])) {
                throw new LogicException('Payment ownership, version, amount, and currency are immutable.');
            }

            if (!$payment->isDirty('status')) {
                return;
            }

            $previousStatus = $payment->getOriginal('status');
            $nextStatus = $payment->status;

            if (!in_array($nextStatus, self::STATUSES, true)) {
                throw new LogicException('Invalid payment status.');
            }

            if ($previousStatus === self::STATUS_PAID && $nextStatus !== self::STATUS_PAID) {
                throw new LogicException('A paid payment cannot be reversed.');
            }

            if ($previousStatus !== self::STATUS_PENDING && $nextStatus !== $previousStatus) {
                throw new LogicException('Failed and cancelled attempts are terminal.');
            }

            if (
                $nextStatus === self::STATUS_PAID
                && ((float) $payment->amount !== 1000.0
                    || $payment->currency !== 'XOF'
                    || !$payment->transaction_id
                    || !$payment->paid_at)
            ) {
                throw new LogicException('A payment must have the fixed amount, currency, and confirmation details.');
            }
        });
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_PAID;
    }

    /**
     * Payment belongs to a user.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Payment belongs to a resume.
     */
    public function resume(): BelongsTo
    {
        return $this->belongsTo(Resume::class);
    }

    public function resumeVersion(): BelongsTo
    {
        return $this->belongsTo(ResumeVersion::class);
    }
}
