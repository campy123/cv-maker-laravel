<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\ResumeVersion;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/** Central definition of a payment that grants access to a specific version. */
class EligiblePayment
{
    public function query(): Builder
    {
        return DB::table('payments as p')
            ->join('resume_versions as rv', function ($join): void {
                $join->on('rv.id', '=', 'p.resume_version_id')
                    ->on('rv.resume_id', '=', 'p.resume_id');
            })
            ->join('resumes as r', function ($join): void {
                $join->on('r.id', '=', 'p.resume_id')
                    ->on('r.id', '=', 'rv.resume_id')
                    ->on('r.user_id', '=', 'p.user_id');
            })
            ->join('users as u', 'u.id', '=', 'r.user_id')
            ->where('p.status', Payment::STATUS_PAID)
            ->where('p.amount', PaymentSimulationService::AMOUNT)
            ->where('p.currency', PaymentSimulationService::CURRENCY);
    }

    public function existsForVersion(
        ResumeVersion $version,
        ?int $userId = null,
        ?int $resumeId = null
    ): bool {
        $query = $this->query()->where('p.resume_version_id', $version->getKey());

        if ($userId !== null) {
            $query->where('p.user_id', $userId);
        }

        if ($resumeId !== null) {
            $query->where('p.resume_id', $resumeId);
        }

        return $query->exists();
    }
}
