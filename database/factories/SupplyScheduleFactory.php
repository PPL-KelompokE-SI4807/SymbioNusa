<?php

namespace Database\Factories;

use App\Enums\SupplyFrequency;
use App\Enums\SupplyScheduleStatus;
use App\Models\Listing;
use App\Models\SupplySchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SupplySchedule>
 */
class SupplyScheduleFactory extends Factory
{
    protected $model = SupplySchedule::class;

    public function definition(): array
    {
        $mulai = now()->startOfDay()->addDays(2);

        return [
            'frekuensi' => SupplyFrequency::MINGGUAN,
            'volume_per_periode_kg' => 500.00,
            'mulai' => $mulai->toDateString(),
            'selesai' => $mulai->copy()->addMonths(3)->toDateString(),
            'listings_id_listings' => Listing::factory(),
            'status' => SupplyScheduleStatus::AKTIF,
        ];
    }

    public function weekly(): static
    {
        return $this->state(fn () => [
            'frekuensi' => SupplyFrequency::MINGGUAN,
        ]);
    }

    public function monthly(): static
    {
        return $this->state(fn () => [
            'frekuensi' => SupplyFrequency::BULANAN,
        ]);
    }

    public function stopped(): static
    {
        return $this->state(fn () => [
            'status' => SupplyScheduleStatus::DIHENTIKAN,
        ]);
    }
}
