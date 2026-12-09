<?php

namespace App\Http\Requests\Concerns;

use App\Enums\SupplyScheduleStatus;
use App\Models\Listing;
use App\Models\SupplySchedule;
use App\Support\Format;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

trait ValidatesSupplySchedule
{
    protected function listingBelongsToOtherCompany(?int $listingId): bool
    {
        if (! $listingId) {
            return false;
        }

        $user = $this->user();
        if (! $user || ! $user->id_company) {
            return false;
        }

        $listing = Listing::find($listingId);

        return $listing !== null && (int) $listing->companies_id_company !== (int) $user->id_company;
    }

    protected function validateScheduleAgainstListing(
        Validator $validator,
        ?Listing $listing,
        ?int $excludeScheduleId = null
    ): void {
        if (! $listing) {
            return;
        }

        if ($listing->status === 'DIARSIPKAN') {
            $validator->errors()->add(
                'listings_id_listings',
                'Jadwal pasokan tidak dapat dikaitkan dengan listing yang sudah diarsipkan.'
            );

            return;
        }

        $volumePerPeriod = (float) $this->input('volume_per_periode_kg');
        $announcedCapacity = (float) $listing->volume_kg;

        if ($volumePerPeriod > $announcedCapacity) {
            $validator->errors()->add(
                'volume_per_periode_kg',
                'Volume per periode tidak boleh melebihi kapasitas listing yang diumumkan ('.Format::number($announcedCapacity).' kg).'
            );

            return;
        }

        $mulaiInput = $this->input('mulai');
        if (! $mulaiInput) {
            return;
        }

        $newStart = Carbon::parse((string) $mulaiInput)->startOfDay();
        $newEnd = $this->input('selesai')
            ? Carbon::parse((string) $this->input('selesai'))->startOfDay()
            : null;

        $otherActiveVolume = SupplySchedule::query()
            ->where('listings_id_listings', $listing->id_listings)
            ->where('status', SupplyScheduleStatus::AKTIF->value)
            ->when($excludeScheduleId !== null, fn ($q) => $q->where('id_supply_schedule', '!=', $excludeScheduleId))
            ->get()
            ->filter(function (SupplySchedule $other) use ($newStart, $newEnd): bool {
                $otherStart = $other->mulai?->copy()->startOfDay();
                $otherEnd = $other->selesai?->copy()->startOfDay();

                if ($otherStart === null) {
                    return true;
                }

                $startsBeforeOtherEnds = $otherEnd === null || $newStart->lte($otherEnd);
                $otherStartsBeforeNewEnds = $newEnd === null || $otherStart->lte($newEnd);

                return $startsBeforeOtherEnds && $otherStartsBeforeNewEnds;
            })
            ->sum(fn (SupplySchedule $other): float => (float) $other->volume_per_periode_kg);

        if (($otherActiveVolume + $volumePerPeriod) > $announcedCapacity) {
            $remaining = max(0, $announcedCapacity - $otherActiveVolume);
            $validator->errors()->add(
                'volume_per_periode_kg',
                'Total volume jadwal aktif pada periode yang sama melebihi kapasitas listing (sisa kuota jadwal tersedia: '.Format::number($remaining).' kg).'
            );
        }
    }

    /**
     * @return array<string, string>
     */
    public function scheduleMessages(): array
    {
        return [
            'listings_id_listings.required' => 'Listing material wajib dipilih.',
            'listings_id_listings.exists' => 'Listing material yang dipilih tidak ditemukan.',
            'frekuensi.required' => 'Frekuensi pasokan wajib dipilih.',
            'frekuensi.enum' => 'Frekuensi pasokan hanya boleh Mingguan atau Bulanan.',
            'volume_per_periode_kg.required' => 'Volume per periode wajib diisi.',
            'volume_per_periode_kg.numeric' => 'Volume per periode harus berupa angka.',
            'volume_per_periode_kg.min' => 'Volume per periode minimal 0,01 kg.',
            'mulai.required' => 'Tanggal mulai wajib diisi.',
            'mulai.date' => 'Format tanggal mulai tidak valid.',
            'mulai.after_or_equal' => 'Tanggal mulai tidak boleh sebelum hari ini.',
            'selesai.date' => 'Format tanggal selesai tidak valid.',
            'selesai.after_or_equal' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.',
        ];
    }
}
