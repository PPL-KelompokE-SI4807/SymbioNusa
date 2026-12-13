<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Company;
use App\Models\Listing;
use App\Models\PurchaseOrder;
use App\Models\Review;
use App\Models\User;
use App\Services\Review\PartnerScoreService;
use App\Services\Review\ReviewModerationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-19')]
class PartnerScoreTest extends TestCase
{
    use DatabaseTransactions;

    public function test_scores_include_legacy_reviews_and_exclude_moderated_reviews(): void
    {
        $seller = Company::factory()->seller()->create();
        $legacy = Review::factory()->create([
            'purchase_orders_id_purchase_order' => PurchaseOrder::factory()->state(['status' => OrderStatus::SELESAI, 'companies_id_seller' => $seller->id_company]),
            'rating' => 2,
        ]);
        $current = Review::factory()->create([
            'purchase_orders_id_purchase_order' => PurchaseOrder::factory()->state(['status' => OrderStatus::SELESAI, 'companies_id_seller' => $seller->id_company]),
            'rating' => 5,
            'rating_mutu' => 4,
            'rating_ketepatan' => 5,
            'rating_komunikasi' => 5,
        ]);
        $otherReview = Review::factory()->create(['rating' => 1]);
        $unrated = Company::factory()->create();
        $scores = app(PartnerScoreService::class);

        $this->assertEquals([
            $seller->id_company => ['count' => 2, 'overall' => 3.3, 'mutu' => 4.0, 'ketepatan' => 5.0, 'komunikasi' => 5.0],
            $otherReview->companies_id_target_company => ['count' => 1, 'overall' => 1.0, 'mutu' => null, 'ketepatan' => null, 'komunikasi' => null],
        ], $scores->forCompanies([$seller->id_company, $otherReview->companies_id_target_company, $unrated->id_company]));
        $this->assertNull($scores->forCompany($unrated->id_company));

        $admin = User::factory()->admin()->create();
        $moderation = app(ReviewModerationService::class);
        $moderation->delete($current, $admin, 'Komentar mengandung spam.');
        $this->assertSame(['count' => 1, 'overall' => 2.0, 'mutu' => null, 'ketepatan' => null, 'komunikasi' => null],
            $scores->forCompany($seller->id_company));

        $moderation->delete($legacy, $admin, 'Komentar mengandung spam.');
        $this->assertNull($scores->forCompany($seller->id_company));
    }

    public function test_score_is_visible_on_profile_catalog_and_review_form(): void
    {
        $this->withoutVite();
        $review = Review::factory()->create([
            'rating' => 5,
            'rating_mutu' => 4,
            'rating_ketepatan' => 5,
            'rating_komunikasi' => 5,
            'komentar' => 'Komentar ulasan tidak tampil di ringkasan skor.',
        ]);
        $listing = Listing::factory()->create(['companies_id_company' => $review->companies_id_target_company]);
        $seller = User::factory()->seller($review->targetCompany)->create();
        $buyer = User::factory()->buyer($review->authorCompany)->create();
        $unrated = Listing::factory()->create();

        $this->actingAs($seller)->get(route('companies.edit'))->assertOk()
            ->assertSee('4,7/5')->assertSee('dari 1 ulasan')->assertDontSee($review->komentar);

        $this->actingAs($buyer)->get(route('catalog.index'))->assertOk()->assertSee('4,7/5');
        $this->get(route('catalog.show', $listing))->assertOk()
            ->assertSee('4,7/5')->assertSee('dari 1 ulasan')->assertDontSee($review->komentar);
        $this->get(route('catalog.show', $unrated))->assertOk()->assertSee('Belum ada ulasan.');
        $this->get(route('reviews.show', $review))->assertOk()->assertSee('Skor Mitra')->assertSee('4,7/5');
    }
}
