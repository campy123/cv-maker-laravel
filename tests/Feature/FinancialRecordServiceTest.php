<?php

use App\Models\FinancialRecord;
use App\Models\Payment;
use App\Models\Resume;
use App\Models\ResumeVersion;
use App\Models\User;
use App\Services\EligiblePaymentRevenue;
use App\Services\FinancialRecordService;
use App\Services\ResumeVersionService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

function financialRecordPayment(string $status = 'paid', string $template = 'modern'): Payment
{
    $user = User::factory()->create();
    $resume = Resume::create([
        'user_id' => $user->id,
        'title' => 'Financial ledger test',
        'language' => 'fr',
        'template' => $template,
        'status' => 'draft',
    ]);
    $version = app(ResumeVersionService::class)->prepare($resume);
    $payment = Payment::create([
        'user_id' => $user->id,
        'resume_id' => $resume->id,
        'resume_version_id' => $version->id,
        'amount' => 1000,
        'currency' => 'XOF',
        'provider' => 'simulation',
        'status' => 'pending',
    ]);

    if ($status !== 'pending') {
        $payment->update([
            'status' => $status,
            'transaction_id' => $status === 'paid' ? 'FIN-' . Str::uuid() : null,
            'paid_at' => $status === 'paid' ? now() : null,
        ]);
    }

    return $payment->fresh();
}

it('archives an admissible paid payment as a minimal independent immutable record', function () {
    $payment = financialRecordPayment();
    $record = app(FinancialRecordService::class)->archive($payment);

    expect($record->payment_status)->toBe(FinancialRecord::STATUS_PAID)
        ->and((float) $record->amount)->toBe(1000.0)
        ->and($record->currency)->toBe('XOF')
        ->and($record->provider)->toBe('simulation')
        ->and($record->confirmed_at)->not->toBeNull()
        ->and($record->record_type)->toBe(FinancialRecord::TYPE_PAYMENT)
        ->and($record->source_fingerprint)->toMatch('/^[a-f0-9]{64}$/');

    foreach (['user_id', 'resume_id', 'resume_version_id', 'transaction_id', 'snapshot', 'email', 'name', 'pdf_url'] as $excluded) {
        expect(Schema::hasColumn('financial_records', $excluded))->toBeFalse();
    }
    expect(Schema::getForeignKeys('financial_records'))->toBeEmpty();
    $this->assertDatabaseHas('payments', ['id' => $payment->id, 'status' => 'paid']);
    expect($payment->resumeVersion->fresh()->snapshot)->not->toBeEmpty();
});

it('rejects pending failed and cancelled source payment attempts', function (string $status) {
    $payment = financialRecordPayment($status);

    expect(fn () => app(FinancialRecordService::class)->archive($payment))
        ->toThrow(LogicException::class);
    $this->assertDatabaseCount('financial_records', 0);
})->with(['pending', 'failed', 'cancelled']);

it('rejects wrong amount currency and incoherent ownership using EligiblePayment', function () {
    $payment = financialRecordPayment();

    DB::unprepared('DROP TRIGGER payments_validate_version_update');
    DB::unprepared('DROP TRIGGER payments_price_immutable');
    DB::table('payments')->where('id', $payment->id)->update(['amount' => 999]);
    expect(fn () => app(FinancialRecordService::class)->archive($payment->fresh()))->toThrow(LogicException::class);

    DB::table('payments')->where('id', $payment->id)->update(['amount' => 1000, 'currency' => 'EUR']);
    expect(fn () => app(FinancialRecordService::class)->archive($payment->fresh()))->toThrow(LogicException::class);

    $other = User::factory()->create();
    DB::table('payments')->where('id', $payment->id)->update(['currency' => 'XOF', 'user_id' => $other->id]);
    expect(fn () => app(FinancialRecordService::class)->archive($payment->fresh()))->toThrow(LogicException::class);
    $this->assertDatabaseCount('financial_records', 0);
});

it('requires a confirmation date but does not retain a provider transaction reference', function () {
    $payment = financialRecordPayment();
    DB::unprepared('DROP TRIGGER payments_validate_version_update');
    DB::table('payments')->where('id', $payment->id)->update(['transaction_id' => null]);

    $record = app(FinancialRecordService::class)->archive($payment->fresh());
    expect($record->confirmed_at)->not->toBeNull();

    $withoutDate = financialRecordPayment();
    DB::table('payments')->where('id', $withoutDate->id)->update(['paid_at' => null]);
    expect(fn () => app(FinancialRecordService::class)->archive($withoutDate->fresh()))
        ->toThrow(LogicException::class, 'A confirmed payment date is required');
});

it('is idempotent for one source payment and keeps distinct equal-value payments distinct', function () {
    $firstPayment = financialRecordPayment();
    $secondPayment = financialRecordPayment();
    $service = app(FinancialRecordService::class);

    $first = $service->archive($firstPayment);
    $again = $service->archive($firstPayment->fresh());
    $second = $service->archive($secondPayment);

    expect($again->id)->toBe($first->id)
        ->and($second->id)->not->toBe($first->id)
        ->and(FinancialRecord::count())->toBe(2)
        ->and(FinancialRecord::query()->distinct('source_fingerprint')->count())->toBe(2);
});

it('uses the unique source fingerprint as the final concurrent insert guard', function () {
    $payment = financialRecordPayment();
    $record = app(FinancialRecordService::class)->archive($payment);

    expect(fn () => DB::table('financial_records')->insert([
        'record_uuid' => (string) Str::uuid(),
        'source_fingerprint' => $record->source_fingerprint,
        'amount' => 1000,
        'currency' => 'XOF',
        'provider' => 'simulation',
        'payment_status' => 'paid',
        'confirmed_at' => now(),
        'record_type' => FinancialRecord::TYPE_PAYMENT,
        'created_at' => now(),
        'updated_at' => now(),
    ]))->toThrow(QueryException::class);

    $this->assertDatabaseCount('financial_records', 1);
});

it('records legacy baseline provenance without claiming the snapshot is historically exact', function () {
    $payment = financialRecordPayment();
    $version = $payment->resumeVersion;
    $legacy = ResumeVersion::create([
        'resume_id' => $version->resume_id,
        'version_number' => 2,
        'snapshot' => $version->snapshot,
        'content_hash' => hash('sha256', 'legacy-financial-record-' . Str::uuid()),
        'source' => 'legacy_baseline',
    ]);
    // The payment relation is immutable by normal model operations; create a synthetic
    // legacy payment row directly to reflect the historical migration state.
    $legacyPaymentId = DB::table('payments')->insertGetId([
        'user_id' => $payment->user_id,
        'resume_id' => $payment->resume_id,
        'resume_version_id' => $legacy->id,
        'amount' => 1000,
        'currency' => 'XOF',
        'provider' => 'simulation',
        'transaction_id' => null,
        'status' => 'pending',
        'paid_at' => null,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    DB::table('payments')->where('id', $legacyPaymentId)->update([
        'transaction_id' => 'LEGACY-' . Str::uuid(),
        'status' => 'paid',
        'paid_at' => now(),
    ]);

    $record = app(FinancialRecordService::class)->archive(Payment::findOrFail($legacyPaymentId));

    expect($record->record_type)->toBe(FinancialRecord::TYPE_LEGACY_BASELINE);
    $this->assertDatabaseHas('resume_versions', ['id' => $legacy->id, 'source' => 'legacy_baseline']);
});

it('blocks Eloquent and direct SQL updates or deletes and leaves operational revenue unchanged', function () {
    $payment = financialRecordPayment();
    $record = app(FinancialRecordService::class)->archive($payment);

    expect(fn () => $record->forceFill(['provider' => 'changed'])->save())->toThrow(LogicException::class)
        ->and(fn () => $record->delete())->toThrow(LogicException::class)
        ->and(fn () => DB::table('financial_records')->where('id', $record->id)->update(['provider' => 'changed']))
            ->toThrow(QueryException::class)
        ->and(fn () => DB::table('financial_records')->where('id', $record->id)->delete())
            ->toThrow(QueryException::class);

    expect(app(EligiblePaymentRevenue::class)->versions()->count())->toBe(1)
        ->and(DB::table('payments')->where('id', $payment->id)->exists())->toBeTrue();
});
