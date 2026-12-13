<?php

namespace Database\Factories;

use App\Enums\DisputeStatus;
use App\Enums\DisputeType;
use App\Enums\OrderStatus;
use App\Models\Company;
use App\Models\Dispute;
use App\Models\PurchaseOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Dispute>
 */
class DisputeFactory extends Factory
{
    protected $model = Dispute::class;

    public function definition(): array
    {
        return [
            'jenis' => DisputeType::SELISIH_TONASE,
            'deskripsi' => 'Selisih berat timbang di gudang melebihi batas toleransi kontrak.',
            'bukti_url' => null,
            'status' => DisputeStatus::DIBUKA,
            'putusan' => null,
            'purchase_orders_id_purchase_order' => PurchaseOrder::factory()->state([
                'status' => OrderStatus::SENGKETA,
            ]),
            'companies_id_company' => function (array $attributes): int {
                $po = PurchaseOrder::find($attributes['purchase_orders_id_purchase_order']);

                return $po !== null ? (int) $po->companies_id_buyer : Company::factory()->buyer()->create()->id_company;
            },
        ];
    }

    public function diproses(): static
    {
        return $this->state(fn () => [
            'status' => DisputeStatus::DIPROSES,
        ]);
    }

    public function selesai(string $putusan = 'Penyesuaian harga disetujui sesuai bukti timbang.'): static
    {
        return $this->state(fn () => [
            'status' => DisputeStatus::SELESAI,
            'putusan' => $putusan,
        ]);
    }

    public function ditarik(): static
    {
        return $this->state(fn () => [
            'status' => DisputeStatus::DITARIK,
        ]);
    }

    public function mutu(): static
    {
        return $this->state(fn () => [
            'jenis' => DisputeType::MUTU,
            'deskripsi' => 'Material terkontaminasi saat dibongkar di gudang Buyer.',
        ]);
    }
}
