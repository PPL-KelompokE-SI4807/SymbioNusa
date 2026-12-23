<?php

namespace App\Services\Inspector;

use App\Enums\InspectionOutcome;
use App\Enums\InspectionResultStatus;
use App\Models\Inspection;
use App\Models\ListingAttachment;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Layanan query baca untuk daftar laporan mutu dan bukti digital listing (PBI-19 / SYM-23).
 */
class InspectionReportQueryService
{
    /**
     * Daftar penugasan inspeksi beserta status laporan mutunya untuk Inspector atau Admin.
     *
     * @return LengthAwarePaginator<int, Inspection>
     */
    public function getInspectionsForReportList(
        User $user,
        ?string $reportStatus = null,
        int $perPage = 10,
        ?string $search = null,
        ?string $outcome = null
    ): LengthAwarePaginator {
        $query = Inspection::query()->with([
            'purchaseOrder.seller',
            'purchaseOrder.buyer',
            'purchaseOrder.rfqContract.listing.category',
            'inspector',
            'result',
        ]);

        if ($user->role === 'INSPECTOR') {
            $query->where('users_id_user', $user->id_user);
        }

        $this->applyReportStatusFilter($query, $reportStatus);
        $this->applyOutcomeFilter($query, $outcome);
        $this->applySearchFilter($query, $search);

        return $query->orderByDesc('id_inspection')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Ringkasan jumlah laporan mutu per status/hasil untuk Inspector terkait atau seluruh platform (Admin).
     *
     * @return array{belum_diisi: int, draf: int, lulus: int, gagal: int}
     */
    public function getReportSummaryCounts(User $user): array
    {
        $base = Inspection::query();
        if ($user->role === 'INSPECTOR') {
            $base->where('users_id_user', $user->id_user);
        }

        return [
            'belum_diisi' => (clone $base)->whereDoesntHave('result')->count(),
            'draf' => (clone $base)->whereHas('result', fn ($q) => $q->where('status', InspectionResultStatus::DRAF->value))->count(),
            'lulus' => (clone $base)->whereHas('result', fn ($q) => $q->where('status', InspectionResultStatus::FINAL->value)->where('hasil', InspectionOutcome::LULUS->value))->count(),
            'gagal' => (clone $base)->whereHas('result', fn ($q) => $q->where('status', InspectionResultStatus::FINAL->value)->where('hasil', InspectionOutcome::GAGAL->value))->count(),
        ];
    }

    /**
     * Mengumpulkan bukti digital listing aktif untuk referensi penilaian pada mode Desk.
     *
     * @return Collection<int, ListingAttachment>
     */
    public function getListingEvidence(Inspection $inspection): Collection
    {
        $listing = $inspection->purchaseOrder->rfqContract?->listing;

        if (! $listing) {
            return new Collection;
        }

        return ListingAttachment::query()
            ->where('listings_id_listings', $listing->id_listings)
            ->where('status', 'AKTIF')
            ->get();
    }

    /**
     * @param  Builder<Inspection>  $query
     */
    private function applyReportStatusFilter(Builder $query, ?string $reportStatus): void
    {
        if ($reportStatus === 'BELUM_DIISI') {
            $query->whereDoesntHave('result');

            return;
        }

        if (in_array($reportStatus, [InspectionResultStatus::DRAF->value, InspectionResultStatus::FINAL->value], true)) {
            $query->whereHas('result', fn ($q) => $q->where('status', $reportStatus));
        }
    }

    /**
     * @param  Builder<Inspection>  $query
     */
    private function applyOutcomeFilter(Builder $query, ?string $outcome): void
    {
        if (in_array($outcome, [InspectionOutcome::LULUS->value, InspectionOutcome::GAGAL->value], true)) {
            $query->whereHas('result', fn ($q) => $q->where('hasil', $outcome));
        }
    }

    /**
     * @param  Builder<Inspection>  $query
     */
    private function applySearchFilter(Builder $query, ?string $search): void
    {
        $trimmed = is_string($search) ? trim($search) : '';
        if ($trimmed === '') {
            return;
        }

        $cleanedNumber = preg_replace('/^po[\s#\-_]*/i', '', $trimmed);
        $poId = is_string($cleanedNumber) && $cleanedNumber !== '' && ctype_digit($cleanedNumber)
            ? (int) $cleanedNumber
            : null;

        $query->where(function (Builder $q) use ($trimmed, $poId): void {
            if ($poId !== null) {
                $q->where('purchase_orders_id_purchase_order', $poId);
            } else {
                $q->where('purchase_orders_id_purchase_order', 'like', "%{$trimmed}%");
            }

            $q->orWhereHas('purchaseOrder.seller', fn ($sq) => $sq->where('nama', 'like', "%{$trimmed}%"))
                ->orWhereHas('purchaseOrder.buyer', fn ($bq) => $bq->where('nama', 'like', "%{$trimmed}%"))
                ->orWhereHas('purchaseOrder.rfqContract.listing.category', fn ($cq) => $cq->where('nama', 'like', "%{$trimmed}%"));
        });
    }
}
