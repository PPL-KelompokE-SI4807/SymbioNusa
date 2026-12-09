<?php

namespace Database\Factories;

use App\Enums\InvoiceStatus;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    protected $model = Invoice::class;

    public function definition(): array
    {
        return [
            'nomor' => 'INV-'.now('Asia/Jakarta')->year.'-'.fake()->unique()->numerify('####'),
            'total' => 15000000.00,
            'jatuh_tempo' => now('Asia/Jakarta')->addDays(3)->toDateString(),
            'status' => InvoiceStatus::TERBIT->value,
            'purchase_orders_id_purchase_order' => PurchaseOrder::factory()->invoiced(),
        ];
    }

    public function terbit(): static
    {
        return $this->state(fn () => ['status' => InvoiceStatus::TERBIT->value]);
    }

    public function dibayar(): static
    {
        return $this->state(fn () => ['status' => InvoiceStatus::DIBAYAR->value]);
    }

    public function void(): static
    {
        return $this->state(fn () => ['status' => InvoiceStatus::VOID->value]);
    }
}
