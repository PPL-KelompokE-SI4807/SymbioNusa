<?php

namespace Tests\Unit;

use App\Enums\OrderStatus;
use App\Models\Company;
use App\Models\PurchaseOrder;
use App\Models\Review;
use App\Models\User;
use App\Policies\ReviewPolicy;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-19')]
class ReviewEditPolicyTest extends TestCase
{
    #[DataProvider('editCases')]
    public function test_edit_permission(?string $createdAt, int $authorCompany, OrderStatus $status, bool $expected): void
    {
        $this->travelTo(now()->setDate(2026, 12, 10)->setTime(12, 0));

        $user = new User(['role' => 'BUYER', 'id_company' => 10]);
        $user->setRelation('company', new Company(['tipe' => 'BUYER']));
        $order = new PurchaseOrder([
            'status' => $status,
            'companies_id_buyer' => 10,
            'companies_id_seller' => 20,
        ]);
        $review = new Review(['companies_id_company' => $authorCompany]);
        $review->setAttribute('dibuat_pada', $createdAt);
        $review->setRelation('purchaseOrder', $order);

        $this->assertSame($expected, (new ReviewPolicy)->update($user, $review));
    }

    /** @return array<string, array{string|null, int, OrderStatus, bool}> */
    public static function editCases(): array
    {
        return [
            'within seven days' => ['2026-12-03 12:00:01', 10, OrderStatus::SELESAI, true],
            'exactly seven days' => ['2026-12-03 12:00:00', 10, OrderStatus::SELESAI, true],
            'past seven days' => ['2026-12-03 11:59:59', 10, OrderStatus::SELESAI, false],
            'legacy review' => [null, 10, OrderStatus::SELESAI, false],
            'other party review' => ['2026-12-03 12:00:00', 20, OrderStatus::SELESAI, false],
            'unfinished order' => ['2026-12-03 12:00:00', 10, OrderStatus::DITERIMA, false],
        ];
    }
}
