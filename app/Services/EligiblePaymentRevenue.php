<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;

/** Shared, version-deduplicated definition of admissible XOF revenue. */
class EligiblePaymentRevenue
{
    public function __construct(private readonly EligiblePayment $eligiblePayments)
    {
    }

    public function versions(bool $excludeLegacy = false): Builder
    {
        $query = $this->eligiblePayments->query();

        if ($excludeLegacy) {
            $query->where('rv.source', '!=', 'legacy_baseline');
        }

        return $query
            ->groupBy('p.resume_version_id', 'rv.source', 'rv.version_number', 'r.title', 'u.name')
            ->select([
                'p.resume_version_id',
                'rv.source',
                'rv.version_number',
                'r.title as resume_title',
                'u.name as user_name',
            ])
            ->selectRaw('MIN(p.paid_at) as confirmed_at');
    }
}
