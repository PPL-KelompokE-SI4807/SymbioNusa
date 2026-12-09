<?php

namespace App\Services\SupplySchedule;

use App\Enums\SupplyFrequency;
use App\Enums\SupplyScheduleStatus;
use App\Models\Listing;
use App\Models\SupplySchedule;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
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
     * @return array<string, mixed>
     */
    public function getSellerDashboardData(int $companyId, array $filters = [], ?Carbon $referenceDate = null): array
    {
        $now = ($referenceDate ?? now())->copy()->startOfDay();
        $monthParam = is_string($filters['bulan'] ?? null) ? $filters['bulan'] : null;

        try {
            $selectedMonth = $monthParam && preg_match('/^\d{4}-\d{2}$/', $monthParam)
                ? Carbon::createFromFormat('Y-m', $monthParam)->startOfMonth()
                : $now->copy()->startOfMonth();
        } catch (\Throwable) {
            $selectedMonth = $now->copy()->startOfMonth();
        }

        $schedules = $this->getSellerSchedules($companyId, $filters);
        $activeSchedules = SupplySchedule::query()
            ->forCompany($companyId)
            ->active()
            ->with(['listing.category'])
            ->get();

        $allStoppedCount = SupplySchedule::query()
            ->forCompany($companyId)
            ->where('status', SupplyScheduleStatus::DIHENTIKAN->value)
            ->count();

        $nextSupplyDate = $this->findNextSupplyDate($activeSchedules, $now);
        $projection = $this->buildThreeMonthProjection($activeSchedules, $now);
        $totalThreeMonthKg = array_sum(array_column($projection, 'total_kg'));

        $sellerListings = Listing::query()
            ->forCompany($companyId)
            ->where('status', '!=', 'DIARSIPKAN')
            ->with('category')
            ->orderBy('judul')
            ->get();

        return [
            'schedules' => $schedules,
            'sellerListings' => $sellerListings,
            'summary' => [
                'aktif_count' => $activeSchedules->count(),
                'dihentikan_count' => $allStoppedCount,
                'next_date' => $nextSupplyDate,
                'total_three_month_kg' => $totalThreeMonthKg,
            ],
            'calendar' => $this->buildMonthCalendar($activeSchedules, $selectedMonth, $now),
            'projection' => $projection,
        ];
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

    /**
     * Menghitung daftar tanggal kejadian jadwal pasokan di antara $from dan $to (inklusif).
     *
     * @return list<Carbon>
     */
    public function occurrencesBetween(SupplySchedule $schedule, Carbon $from, Carbon $to, ?int $limit = null): array
    {
        if ($schedule->mulai === null || $schedule->frekuensi === null) {
            return [];
        }

        $anchor = $schedule->mulai->copy()->startOfDay();
        $windowStart = $from->copy()->startOfDay();
        $effectiveStart = $anchor->gt($windowStart) ? $anchor->copy() : $windowStart;

        $windowEnd = $to->copy()->endOfDay();
        if ($schedule->selesai !== null) {
            $scheduleEnd = $schedule->selesai->copy()->endOfDay();
            if ($scheduleEnd->lt($windowEnd)) {
                $windowEnd = $scheduleEnd;
            }
        }

        if ($effectiveStart->gt($windowEnd)) {
            return [];
        }

        $dates = [];
        $step = 0;

        while (true) {
            $current = match ($schedule->frekuensi) {
                SupplyFrequency::MINGGUAN => $anchor->copy()->addWeeks($step),
                SupplyFrequency::BULANAN => $anchor->copy()->addMonthsNoOverflow($step),
            };

            if ($current->gt($windowEnd)) {
                break;
            }

            if ($current->gte($effectiveStart)) {
                $dates[] = $current;
                if ($limit !== null && count($dates) >= $limit) {
                    break;
                }
            }

            $step++;
            if ($step > 1000) {
                break;
            }
        }

        return $dates;
    }

    /**
     * Menghasilkan pratinjau periode pasokan berikutnya dari input mentah atau jadwal tersimpan.
     *
     * @return list<string>
     */
    public function previewNextOccurrences(
        SupplyFrequency|string $frekuensi,
        string $mulai,
        ?string $selesai = null,
        int $count = 4,
        ?Carbon $from = null
    ): array {
        $freqEnum = $frekuensi instanceof SupplyFrequency ? $frekuensi : SupplyFrequency::tryFrom($frekuensi);
        if (! $freqEnum) {
            return [];
        }

        $schedule = new SupplySchedule([
            'frekuensi' => $freqEnum->value,
            'mulai' => $mulai,
            'selesai' => $selesai ?: null,
            'status' => SupplyScheduleStatus::AKTIF->value,
        ]);

        $startFrom = ($from ?? now())->copy()->startOfDay();
        $horizonEnd = Carbon::parse($mulai)->addMonths(max(12, $count * 2));
        $dates = $this->occurrencesBetween($schedule, $startFrom, $horizonEnd, $count);

        return array_map(fn (Carbon $date): string => Format::date($date), $dates);
    }

    /**
     * Mengambil jadwal pasokan aktif beserta periode berikutnya untuk tampilan Buyer di katalog.
     *
     * @return list<array{schedule: SupplySchedule, next_dates: list<string>}>
     */
    public function getCatalogSchedules(Listing $listing, ?Carbon $referenceDate = null): array
    {
        $now = ($referenceDate ?? now())->copy()->startOfDay();
        $horizon = $now->copy()->addMonths(6);

        $schedules = $listing->activeSupplySchedules()
            ->orderBy('mulai')
            ->get();

        return $schedules->map(function (SupplySchedule $schedule) use ($now, $horizon): array {
            $dates = $this->occurrencesBetween($schedule, $now, $horizon, 3);

            return [
                'schedule' => $schedule,
                'next_dates' => array_map(fn (Carbon $d): string => Format::date($d), $dates),
            ];
        })->all();
    }

    /**
     * @param  Collection<int, SupplySchedule>  $activeSchedules
     */
    private function findNextSupplyDate(Collection $activeSchedules, Carbon $from): ?Carbon
    {
        $horizon = $from->copy()->addYear();
        $earliest = null;

        foreach ($activeSchedules as $schedule) {
            $next = $this->occurrencesBetween($schedule, $from, $horizon, 1);
            if ($next !== [] && ($earliest === null || $next[0]->lt($earliest))) {
                $earliest = $next[0];
            }
        }

        return $earliest;
    }

    /**
     * Proyeksi volume pasokan aktif untuk 3 bulan ke depan.
     *
     * @param  Collection<int, SupplySchedule>  $activeSchedules
     * @return list<array{label: string, total_kg: float, occurrences: int, pct: int}>
     */
    private function buildThreeMonthProjection(Collection $activeSchedules, Carbon $now): array
    {
        $months = [];
        $maxKg = 0.0;

        for ($i = 0; $i < 3; $i++) {
            $monthStart = $now->copy()->startOfMonth()->addMonths($i);
            $monthEnd = $monthStart->copy()->endOfMonth();
            $from = $i === 0 ? $now->copy() : $monthStart->copy();

            $totalKg = 0.0;
            $occurrences = 0;

            foreach ($activeSchedules as $schedule) {
                $dates = $this->occurrencesBetween($schedule, $from, $monthEnd);
                $count = count($dates);
                $occurrences += $count;
                $totalKg += $count * (float) $schedule->volume_per_periode_kg;
            }

            if ($totalKg > $maxKg) {
                $maxKg = $totalKg;
            }

            $months[] = [
                'label' => $monthStart->locale('id')->translatedFormat('M Y'),
                'total_kg' => $totalKg,
                'occurrences' => $occurrences,
                'pct' => 0,
            ];
        }

        foreach ($months as &$m) {
            $m['pct'] = $maxKg > 0 ? (int) round(($m['total_kg'] / $maxKg) * 100) : 0;
        }
        unset($m);

        return $months;
    }

    /**
     * Membangun kisi kalender bulanan (Senin-Minggu) dengan chip pasokan per tanggal.
     *
     * @param  Collection<int, SupplySchedule>  $activeSchedules
     * @return array<string, mixed>
     */
    private function buildMonthCalendar(Collection $activeSchedules, Carbon $month, Carbon $today): array
    {
        $monthStart = $month->copy()->startOfMonth();
        $monthEnd = $month->copy()->endOfMonth();

        /** @var array<string, list<array{schedule_id: int, judul: string, volume_kg: float, frekuensi: string}>> $eventsByDay */
        $eventsByDay = [];

        foreach ($activeSchedules as $schedule) {
            $dates = $this->occurrencesBetween($schedule, $monthStart, $monthEnd);
            foreach ($dates as $date) {
                $key = $date->toDateString();
                $eventsByDay[$key][] = [
                    'schedule_id' => $schedule->id_supply_schedule,
                    'judul' => $schedule->listing->judul ?? 'Listing',
                    'volume_kg' => (float) $schedule->volume_per_periode_kg,
                    'frekuensi' => $schedule->frekuensi?->label() ?? '-',
                ];
            }
        }

        $gridStart = $monthStart->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $monthEnd->copy()->endOfWeek(Carbon::SUNDAY);

        $weeks = [];
        $cursor = $gridStart->copy();

        while ($cursor->lte($gridEnd)) {
            $week = [];
            for ($d = 0; $d < 7; $d++) {
                $key = $cursor->toDateString();
                $week[] = [
                    'date' => $key,
                    'day' => $cursor->day,
                    'in_month' => $cursor->month === $monthStart->month,
                    'is_today' => $cursor->isSameDay($today),
                    'events' => $eventsByDay[$key] ?? [],
                ];
                $cursor->addDay();
            }
            $weeks[] = $week;
        }

        return [
            'month_label' => $monthStart->locale('id')->translatedFormat('F Y'),
            'current_param' => $monthStart->format('Y-m'),
            'prev_param' => $monthStart->copy()->subMonth()->format('Y-m'),
            'next_param' => $monthStart->copy()->addMonth()->format('Y-m'),
            'weeks' => $weeks,
        ];
    }
}
