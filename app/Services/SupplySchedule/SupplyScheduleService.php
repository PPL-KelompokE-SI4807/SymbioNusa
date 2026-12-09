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
