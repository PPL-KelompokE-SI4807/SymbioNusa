<?php

namespace App\Services\SupplySchedule;

use App\Enums\SupplyFrequency;
use App\Enums\SupplyScheduleStatus;
use App\Models\SupplySchedule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class SupplyScheduleService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function createSchedule(array $data): SupplySchedule
    {
        return DB::transaction(function () use ($data): SupplySchedule {
            return SupplySchedule::create([
                'listings_id_listings' => (int) $data['listings_id_listings'],
                'frekuensi' => $data['frekuensi'],
                'volume_per_periode_kg' => $data['volume_per_periode_kg'],
                'mulai' => $data['mulai'],
                'selesai' => $data['selesai'] ?? null,
                'status' => SupplyScheduleStatus::AKTIF->value,
            ]);
        });
    }

    /**
     * Memperbarui jadwal pasokan tanpa mengubah PO atau kontrak RFQ yang sudah dibuat sebelumnya.
     *
     * @param  array<string, mixed>  $data
     */
    public function updateSchedule(SupplySchedule $schedule, array $data): SupplySchedule
    {
        return DB::transaction(function () use ($schedule, $data): SupplySchedule {
            /** @var SupplySchedule $locked */
            $locked = SupplySchedule::whereKey($schedule->id_supply_schedule)->lockForUpdate()->firstOrFail();

            $locked->update([
                'frekuensi' => $data['frekuensi'],
                'volume_per_periode_kg' => $data['volume_per_periode_kg'],
                'mulai' => $data['mulai'],
                'selesai' => $data['selesai'] ?? null,
            ]);

            return $locked->fresh(['listing.category']) ?? $locked;
        });
    }

    public function stopSchedule(SupplySchedule $schedule): SupplySchedule
    {
        return DB::transaction(function () use ($schedule): SupplySchedule {
            $schedule->update([
                'status' => SupplyScheduleStatus::DIHENTIKAN->value,
            ]);

            return $schedule->fresh(['listing.category']) ?? $schedule;
        });
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, SupplySchedule>
     */
    public function getSellerSchedules(int $companyId, array $filters = [], int $perPage = 10): LengthAwarePaginator
    {
        $query = SupplySchedule::query()
            ->forCompany($companyId)
            ->with(['listing.category'])
            ->orderByRaw("CASE WHEN status = 'AKTIF' THEN 0 ELSE 1 END")
            ->orderBy('mulai');

        if (! empty($filters['q']) && is_string($filters['q'])) {
            $keyword = trim($filters['q']);
            $query->whereHas('listing', function (Builder $q) use ($keyword): void {
                $q->where('judul', 'like', "%{$keyword}%")
                    ->orWhereHas('category', fn (Builder $c) => $c->where('nama', 'like', "%{$keyword}%"));
            });
        }

        if (! empty($filters['frekuensi']) && in_array($filters['frekuensi'], [SupplyFrequency::MINGGUAN->value, SupplyFrequency::BULANAN->value], true)) {
            $query->where('frekuensi', $filters['frekuensi']);
        }

        if (! empty($filters['status']) && in_array($filters['status'], [SupplyScheduleStatus::AKTIF->value, SupplyScheduleStatus::DIHENTIKAN->value], true)) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['listing']) && is_numeric($filters['listing'])) {
            $query->where('listings_id_listings', (int) $filters['listing']);
        }

        return $query->paginate($perPage)->withQueryString();
    }
}
