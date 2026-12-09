<?php

namespace Tests\Feature;

use App\Models\Review;
use App\Models\User;
use App\Services\Review\ReviewModerationService;
use App\Services\Review\ReviewService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-19')]
class ReviewServiceTest extends TestCase
{
    use DatabaseTransactions;

    private bool $temporaryReviews = false;

    private const RATINGS = ['rating_mutu' => 2, 'rating_ketepatan' => 4, 'rating_komunikasi' => 5];

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasColumn('reviews', 'rating_mutu')) {
            // Tabel sesi MySQL ini memakai usulan skema tanpa mengubah tabel asli.
            DB::statement(<<<'SQL'
                CREATE TEMPORARY TABLE reviews (
                    id_review INT AUTO_INCREMENT PRIMARY KEY,
                    rating TINYINT NOT NULL,
                    rating_mutu TINYINT NULL,
                    rating_ketepatan TINYINT NULL,
                    rating_komunikasi TINYINT NULL,
                    komentar TEXT NULL,
                    dibuat_pada TIMESTAMP(6) NULL,
                    diubah_pada TIMESTAMP(6) NULL,
                    purchase_orders_id_purchase_order INT NOT NULL,
                    companies_id_company INT NOT NULL,
                    companies_id_target_company INT NOT NULL,
                    UNIQUE (purchase_orders_id_purchase_order, companies_id_company)
                ) ENGINE=InnoDB
                SQL);
            $this->temporaryReviews = true;
        }
    }

    protected function tearDown(): void
    {
        try {
            if ($this->temporaryReviews) {
                DB::statement('DROP TEMPORARY TABLE reviews');
            }
        } finally {
            parent::tearDown();
        }
    }

    public function test_each_party_can_review_the_other_and_scores_are_derived_from_the_aspects(): void
    {
        $order = Review::factory()->make()->purchaseOrder;
        $buyer = User::factory()->buyer($order->buyer)->create();
        $seller = User::factory()->seller($order->seller)->create();
        $service = app(ReviewService::class);

        $fromBuyer = $service->store($order, $buyer, self::RATINGS);
        $fromSeller = $service->store($order, $seller, self::RATINGS);

        $this->assertDatabaseHas('reviews', [
            'id_review' => $fromBuyer->getKey(),
            'purchase_orders_id_purchase_order' => $order->getKey(),
            'companies_id_company' => $buyer->id_company,
            'companies_id_target_company' => $seller->id_company,
            'rating' => 4,
            ...self::RATINGS,
        ]);
        $this->assertDatabaseHas('reviews', [
            'id_review' => $fromSeller->getKey(),
            'companies_id_company' => $seller->id_company,
            'companies_id_target_company' => $buyer->id_company,
        ]);
        $this->assertNotNull($fromBuyer->refresh()->dibuat_pada);
        $this->assertNull($fromBuyer->diubah_pada);
    }

    public function test_service_rejects_a_duplicate_after_moderation(): void
    {
        $review = Review::factory()->create();
        $order = $review->purchaseOrder;
        $buyer = User::factory()->buyer($review->authorCompany)->create();
        $admin = User::factory()->admin()->create();
        app(ReviewModerationService::class)->delete($review, $admin, 'Komentar mengandung spam.');

        try {
            app(ReviewService::class)->store($order, $buyer, self::RATINGS);
            $this->fail('Ulasan kedua seharusnya ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('ulasan', $exception->errors());
            $this->assertDatabaseMissing('reviews', [
                'purchase_orders_id_purchase_order' => $order->getKey(),
                'companies_id_company' => $buyer->id_company,
            ]);
        }
    }

    public function test_edit_updates_ratings_without_extending_the_deadline(): void
    {
        $start = now()->setMicrosecond(0);
        $this->travelTo($start);
        $order = Review::factory()->make()->purchaseOrder;
        $buyer = User::factory()->buyer($order->buyer)->create();
        $service = app(ReviewService::class);
        $review = $service->store($order, $buyer, self::RATINGS + ['komentar' => 'Komentar awal.']);

        $this->travelTo($start->copy()->addDays(7));
        $edited = $service->update($review, $buyer, ['rating_mutu' => 1, 'rating_ketepatan' => 1, 'rating_komunikasi' => 2]);
        $this->assertSame(1, $edited->rating);
        $this->assertNull($edited->komentar);
        $this->assertTrue($edited->dibuat_pada->equalTo($start));
        $this->assertTrue($edited->diubah_pada->equalTo(now()));

        $this->travelTo($start->copy()->addDays(7)->addMicrosecond());
        $this->expectException(AuthorizationException::class);
        $service->update($review, $buyer, self::RATINGS);
    }
}
