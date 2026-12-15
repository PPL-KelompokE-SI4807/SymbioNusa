<?php

namespace App\Http\Requests\Concerns;

use App\Models\Listing;
use App\Services\SupplySchedule\SupplyScheduleService;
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
        if (! $listing || $validator->errors()->hasAny(['listings_id_listings', 'volume_per_periode_kg', 'mulai', 'selesai'])) {
            return;
        }

        if ($listing->status === 'DIARSIPKAN') {
            $validator->errors()->add(
                'listings_id_listings',
                'Jadwal pasokan tidak dapat dikaitkan dengan listing yang sudah diarsipkan.'
            );

            return;
        }

        $service = app(SupplyScheduleService::class);
        $volumePerPeriodCentikg = $service->toCentikg((string) $this->input('volume_per_periode_kg'));
        $announcedCapacityCentikg = $service->toCentikg($listing->volume_kg);

        if ($volumePerPeriodCentikg > $announcedCapacityCentikg) {
            $validator->errors()->add(
                'volume_per_periode_kg',
                'Volume per periode tidak boleh melebihi kapasitas listing yang diumumkan ('.Format::kgDecimal($service->fromCentikg($announcedCapacityCentikg)).').'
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

        $otherActiveVolumeCentikg = $service->calculateOverlappingActiveVolumeCentikg(
            $listing->id_listings,
            $newStart,
            $newEnd,
            $excludeScheduleId
        );

        if (($otherActiveVolumeCentikg + $volumePerPeriodCentikg) > $announcedCapacityCentikg) {
            $remainingCentikg = max(0, $announcedCapacityCentikg - $otherActiveVolumeCentikg);
            $validator->errors()->add(
                'volume_per_periode_kg',
                'Total volume jadwal aktif pada periode yang sama melebihi kapasitas listing (sisa kuota jadwal tersedia: '.Format::kgDecimal($service->fromCentikg($remainingCentikg)).').'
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
            'volume_per_periode_kg.max' => 'Volume per periode maksimal 9.999.999.999,99 kg.',
            'volume_per_periode_kg.decimal' => 'Volume per periode maksimal 2 angka di belakang koma.',
            'mulai.required' => 'Tanggal mulai wajib diisi.',
            'mulai.date' => 'Format tanggal mulai tidak valid.',
            'mulai.after_or_equal' => 'Tanggal mulai tidak boleh sebelum hari ini.',
            'selesai.date' => 'Format tanggal selesai tidak valid.',
            'selesai.after_or_equal' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.',
        ];
    }
}
