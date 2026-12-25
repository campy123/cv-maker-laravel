<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class FinancialRecord extends Model
{
    public const STATUS_PAID = 'paid';
    public const TYPE_PAYMENT = 'confirmed_payment';
    public const TYPE_LEGACY_BASELINE = 'legacy_baseline_payment';

    protected $guarded = ['*'];

    protected $casts = [
        'amount' => 'decimal:2',
        'confirmed_at' => 'immutable_datetime',
    ];

    protected static function booted(): void
    {
        static::creating(function (FinancialRecord $record): void {
            if (
                (float) $record->amount !== 1000.0
                || $record->currency !== 'XOF'
                || $record->payment_status !== self::STATUS_PAID
                || $record->confirmed_at === null
                || !in_array($record->record_type, [self::TYPE_PAYMENT, self::TYPE_LEGACY_BASELINE], true)
                || !preg_match('/^[a-f0-9]{64}$/', (string) $record->source_fingerprint)
            ) {
                throw new LogicException('Financial records require a complete admissible XOF payment confirmation.');
            }
        });

        static::updating(function (): never {
            throw new LogicException('Financial records are immutable.');
        });

        static::deleting(function (): never {
            throw new LogicException('Financial records cannot be deleted.');
        });
    }
}
