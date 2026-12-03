<?php

namespace Database\Factories;

use App\Enums\AdjustmentStatus;
use App\Enums\ToleranceStatus;
use App\Models\GoodsReceipt;
use App\Models\ShipmentManifest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GoodsReceipt>
 */
class GoodsReceiptFactory extends Factory
{
    protected $model = GoodsReceipt::class;

    public function definition(): array
    {
        return [
            'berat_diterima_kg' => '2000.00',
            'berat_ditolak_kg' => '0.00',
            'kadar_air_persen' => null,
            'selisih_persen' => '0.00',
            'status_toleransi' => ToleranceStatus::DALAM,
            'nilai_penyesuaian_rp' => '0.00',
            'kondisi' => 'Sesuai spesifikasi',
            'catatan' => null,
            'waktu' => now(),
            'shipments_manifests_id_shipment_manifest' => ShipmentManifest::factory()->tiba(),
            'status_penyesuaian' => AdjustmentStatus::TIDAK_ADA,
        ];
    }

    public function diLuarToleransi(): static
    {
        return $this->state(fn () => [
            'berat_diterima_kg' => '1700.00',
            'berat_ditolak_kg' => '300.00',
            'selisih_persen' => '-15.00',
            'status_toleransi' => ToleranceStatus::DI_LUAR,
            'nilai_penyesuaian_rp' => null,
            'kondisi' => 'Sebagian ditolak',
            'status_penyesuaian' => AdjustmentStatus::MENUNGGU,
        ]);
    }
}
