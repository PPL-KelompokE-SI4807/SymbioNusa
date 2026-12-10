<?php

namespace Tests\Unit;

use App\Models\Company;
use App\Models\PurchaseOrder;
use App\Models\Review;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-19')]
class ReviewModelTest extends TestCase
{
    public function test_review_uses_the_existing_schema(): void
    {
        $review = Review::factory()->make([
            'rating' => '4',
            'purchase_orders_id_purchase_order' => 10,
            'companies_id_company' => 20,
            'companies_id_target_company' => 30,
        ]);

        $this->assertSame('reviews', $review->getTable());
        $this->assertSame('id_review', $review->getKeyName());
        $this->assertFalse($review->usesTimestamps());
        $this->assertSame(4, $review->rating);
        $this->assertNull($review->komentar);

        $order = $review->purchaseOrder();
        $this->assertInstanceOf(PurchaseOrder::class, $order->getRelated());
        $this->assertSame('purchase_orders_id_purchase_order', $order->getForeignKeyName());
        $this->assertSame('id_purchase_order', $order->getOwnerKeyName());

        $author = $review->authorCompany();
        $this->assertInstanceOf(Company::class, $author->getRelated());
        $this->assertSame('companies_id_company', $author->getForeignKeyName());
        $this->assertSame('id_company', $author->getOwnerKeyName());

        $target = $review->targetCompany();
        $this->assertInstanceOf(Company::class, $target->getRelated());
        $this->assertSame('companies_id_target_company', $target->getForeignKeyName());
        $this->assertSame('id_company', $target->getOwnerKeyName());
    }
}
