<?php

namespace Tests\Unit;

use App\Enums\OrderStatus;
use App\Http\Requests\StoreReviewRequest;
use App\Models\Company;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-19')]
class StoreReviewRequestTest extends TestCase
{
    #[DataProvider('authorizationCases')]
    public function test_only_the_buyer_and_seller_can_review_a_completed_order(
        string $role,
        ?int $companyId,
        OrderStatus $status,
        bool $expected,
    ): void {
        $order = new PurchaseOrder([
            'status' => $status,
            'companies_id_buyer' => 10,
            'companies_id_seller' => 20,
        ]);
        $route = new Route(['POST'], 'orders/{purchaseOrder}/reviews', []);
        $request = StoreReviewRequest::create('/orders/1/reviews', 'POST');
        $route->bind($request);
        $route->setParameter('purchaseOrder', $order);
        $request->setRouteResolver(fn () => $route);
        $user = new User(['role' => $role, 'id_company' => $companyId]);
        $user->setRelation('company', $companyId === null ? null : new Company(['tipe' => $role]));
        $request->setUserResolver(fn () => $user);

        $this->assertSame($expected, $request->authorize());
    }

    /** @return array<string, array{string, int|null, OrderStatus, bool}> */
    public static function authorizationCases(): array
    {
        return [
            'buyer' => ['BUYER', 10, OrderStatus::SELESAI, true],
            'seller' => ['SELLER', 20, OrderStatus::SELESAI, true],
            'outsider' => ['BUYER', 30, OrderStatus::SELESAI, false],
            'wrong role' => ['SELLER', 10, OrderStatus::SELESAI, false],
            'no company' => ['BUYER', null, OrderStatus::SELESAI, false],
            'admin' => ['ADMIN', 10, OrderStatus::SELESAI, false],
            'unfinished order' => ['BUYER', 10, OrderStatus::DITERIMA, false],
        ];
    }

    public function test_accepts_three_valid_ratings_and_an_optional_comment(): void
    {
        $request = new StoreReviewRequest;
        $input = [
            'rating_mutu' => 1,
            'rating_ketepatan' => 3,
            'rating_komunikasi' => 5,
        ];

        $this->assertSame($input, Validator::make($input + ['rating' => 5], $request->rules())->validate());
    }

    public function test_rejects_missing_or_invalid_aspect_ratings_and_a_long_comment(): void
    {
        $request = new StoreReviewRequest;
        $validator = Validator::make([
            'rating_ketepatan' => 6,
            'rating_komunikasi' => 2.5,
            'komentar' => str_repeat('x', 513),
        ], $request->rules(), $request->messages(), $request->attributes());

        $this->assertSame([
            'rating_mutu',
            'rating_ketepatan',
            'rating_komunikasi',
            'komentar',
        ], array_keys($validator->errors()->toArray()));
    }
}
