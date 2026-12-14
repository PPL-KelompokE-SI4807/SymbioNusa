<?php

namespace App\Services\Review;

use Illuminate\Support\Facades\DB;

/**
 * @phpstan-type PartnerScore array{count: int, overall: float, mutu: float|null, ketepatan: float|null, komunikasi: float|null}
 */
class PartnerScoreService
{
    /** @return PartnerScore|null */
    public function forCompany(int $companyId): ?array
    {
        return $this->forCompanies([$companyId])[$companyId] ?? null;
    }

    /**
     * @param  list<int>  $companyIds
     * @return array<int, PartnerScore>
     */
    public function forCompanies(array $companyIds): array
    {
        if ($companyIds === []) {
            return [];
        }

        $rows = DB::table('reviews')->whereIn('companies_id_target_company', $companyIds)
            ->select('companies_id_target_company')
            ->selectRaw('COUNT(*) AS review_count')
            ->selectRaw('ROUND(AVG(COALESCE(rating_mutu + rating_ketepatan + rating_komunikasi, rating * 3)) / 3, 1) AS overall')
            ->selectRaw('ROUND(AVG(rating_mutu), 1) AS mutu, ROUND(AVG(rating_ketepatan), 1) AS ketepatan, ROUND(AVG(rating_komunikasi), 1) AS komunikasi')
            ->groupBy('companies_id_target_company')->get();

        $scores = [];
        foreach ($rows as $row) {
            $scores[(int) $row->companies_id_target_company] = [
                'count' => (int) $row->review_count,
                'overall' => (float) $row->overall,
                'mutu' => $row->mutu !== null ? (float) $row->mutu : null,
                'ketepatan' => $row->ketepatan !== null ? (float) $row->ketepatan : null,
                'komunikasi' => $row->komunikasi !== null ? (float) $row->komunikasi : null,
            ];
        }

        return $scores;
    }
}
