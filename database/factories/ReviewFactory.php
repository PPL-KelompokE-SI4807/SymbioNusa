<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\PurchaseOrder;
use App\Models\Review;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Review> */
class ReviewFactory extends Factory
{
    protected $model = Review::class;

    public function definition(): array
    {
        return [
            'rating' => 5,
            'komentar' => null,
            'purchase_orders_id_purchase_order' => PurchaseOrder::factory()->state([
                'status' => OrderStatus::SELESAI,
            ]),
            'companies_id_company' => fn (array $attributes): int => $this->purchaseOrder($attributes)->companies_id_buyer,
            'companies_id_target_company' => fn (array $attributes): int => $this->purchaseOrder($attributes)->companies_id_seller,
        ];
    }

    /** @param array<string, mixed> $attributes */
    private function purchaseOrder(array $attributes): PurchaseOrder
    {
        return PurchaseOrder::query()->findOrFail($attributes['purchase_orders_id_purchase_order']);
    }
}
