<?php

namespace Tests\Unit;

use App\Http\Requests\DeleteReviewRequest;
use App\Models\Review;
use App\Models\User;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-19')]
class DeleteReviewRequestTest extends TestCase
{
    #[DataProvider('roleCases')]
    public function test_only_admin_can_request_review_deletion(?string $role, bool $expected): void
    {
        $request = DeleteReviewRequest::create('/admin/reviews/1', 'DELETE');
        $route = new Route(['DELETE'], 'admin/reviews/{review}', []);
        $route->bind($request);
        $route->setParameter('review', new Review);
        $request->setRouteResolver(fn () => $route);
        $request->setUserResolver(fn () => $role === null ? null : new User(['role' => $role]));

        $this->assertSame($expected, $request->authorize());
    }

    /** @return array<string, array{string|null, bool}> */
    public static function roleCases(): array
    {
        return [
            'admin' => ['ADMIN', true],
            'buyer' => ['BUYER', false],
            'seller' => ['SELLER', false],
            'inspector' => ['INSPECTOR', false],
            'guest' => [null, false],
        ];
    }

    public function test_requires_a_text_reason_for_deletion(): void
    {
        $request = new DeleteReviewRequest;

        foreach ([null, '   ', ['Spam'], str_repeat('x', 513)] as $reason) {
            $validator = Validator::make(['alasan' => $reason], $request->rules(), $request->messages());
            $this->assertTrue($validator->errors()->has('alasan'));
        }

        $valid = ['alasan' => 'Komentar mengandung spam.'];
        $this->assertSame($valid, Validator::make($valid, $request->rules())->validate());
    }
}
