<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\OrderStatusHistory;
use App\Models\PurchaseOrder;
use App\Models\Review;
use App\Models\User;
use App\Services\Review\ReviewModerationService;
use DOMDocument;
use DOMXPath;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-19')]
class ReviewModerationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_can_expand_a_long_review_comment(): void
    {
        $this->withoutVite();
        $admin = User::factory()->admin()->create();
        $prefix = str_repeat('a', 70);
        $comment = $prefix.' dan komentar lengkap yang dapat dibuka.';
        Review::factory()->create(['komentar' => $comment]);

        $this->actingAs($admin)->get(route('admin.reviews.index'))->assertOk()
            ->assertSee('<summary', false)
            ->assertSeeInOrder([$prefix.'...</summary>', $comment.'</p>'], false);
    }

    public function test_admin_sees_the_review_date_in_wib_on_the_correct_row(): void
    {
        $this->withoutVite();
        $admin = User::factory()->admin()->create();
        $current = Review::factory()->create(['dibuat_pada' => '2026-12-10 14:23:00']);
        $legacy = Review::factory()->create(['dibuat_pada' => null]);

        $response = $this->actingAs($admin)->get(route('admin.reviews.index'))->assertOk();
        $document = new DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);

        foreach ([[$current, '10/12/2026 14:23 WIB'], [$legacy, '—']] as [$review, $expected]) {
            $order = $review->purchaseOrder->formattedNumber();
            $this->assertSame($expected, $xpath->evaluate('normalize-space(//tr[th[normalize-space()="'.$order.'"]]/td[5])'));
        }
    }

    public function test_review_submission_is_rejected_even_after_the_review_is_moderated(): void
    {
        $review = Review::factory()->create();
        $buyer = User::factory()->buyer($review->authorCompany)->create();
        $seller = User::factory()->seller($review->targetCompany)->create();
        $admin = User::factory()->admin()->create();
        $otherOrder = PurchaseOrder::factory()->create([
            'companies_id_buyer' => $buyer->id_company,
            'status' => OrderStatus::SELESAI,
        ]);
        $url = route('reviews.store', $review->purchase_orders_id_purchase_order);
        $ratings = ['rating_mutu' => 4, 'rating_ketepatan' => 5, 'rating_komunikasi' => 3];

        $this->actingAs($buyer)->postJson($url, $ratings)->assertUnprocessable()->assertJsonValidationErrors('ulasan');

        app(ReviewModerationService::class)->delete($review, $admin, 'Komentar mengandung spam.');

        $this->assertDatabaseMissing('reviews', ['id_review' => $review->getKey()]);
        $this->postJson($url, $ratings)->assertUnprocessable()->assertJsonValidationErrors('ulasan');
        $this->get($url)->assertRedirect(route('reviews.index'))->assertSessionHas('review_notice');
        $this->post(route('reviews.store', $otherOrder), $ratings)->assertRedirect();
        $this->actingAs($seller)->post($url, $ratings)->assertRedirect();
        $this->assertDatabaseHas('reviews', [
            'purchase_orders_id_purchase_order' => $review->purchase_orders_id_purchase_order,
            'companies_id_company' => $seller->id_company,
        ]);
    }

    public function test_admin_deletes_the_review_and_preserves_the_audit_snapshot(): void
    {
        $admin = User::factory()->admin()->create();
        $review = Review::factory()->create(['komentar' => 'Komentar yang dimoderasi.']);
        $service = app(ReviewModerationService::class);

        $service->delete($review, $admin, 'Komentar mengandung spam.', '127.0.0.1');

        $this->assertDatabaseMissing('reviews', ['id_review' => $review->getKey()]);
        $logs = DB::table('audit_logs')
            ->where('aksi', 'review.hapus_moderasi')
            ->where('auditable_type', 'reviews')
            ->where('auditable_id', $review->getKey());

        $this->assertSame(1, $logs->count());
        $log = $logs->first();
        $this->assertNotNull($log);
        $this->assertEquals($admin->id_user, $log->users_id_user);
        $this->assertSame('127.0.0.1', $log->ip_address);

        $snapshot = json_decode($log->nilai_lama, true, flags: JSON_THROW_ON_ERROR);
        $this->assertEquals($review->purchase_orders_id_purchase_order, $snapshot['purchase_orders_id_purchase_order']);
        $this->assertEquals($review->companies_id_company, $snapshot['companies_id_company']);
        $this->assertSame('Komentar yang dimoderasi.', $snapshot['komentar']);
        $this->assertSame('Komentar mengandung spam.', $snapshot['alasan_penghapusan']);

        try {
            $service->delete($review, $admin, 'Permintaan yang diulang.');
            $this->fail('Ulasan yang sudah dihapus seharusnya tidak ditemukan.');
        } catch (ModelNotFoundException) {
            $this->assertSame(1, $logs->count());
        }
    }

    public function test_non_admin_cannot_delete_a_review_through_the_service(): void
    {
        $buyer = User::factory()->buyer()->create();
        $review = Review::factory()->create();

        try {
            app(ReviewModerationService::class)->delete($review, $buyer, 'Komentar mengandung spam.');
            $this->fail('Penghapusan oleh Buyer seharusnya ditolak.');
        } catch (AuthorizationException) {
            $this->assertDatabaseHas('reviews', ['id_review' => $review->getKey()]);
            $this->assertDatabaseMissing('audit_logs', [
                'aksi' => 'review.hapus_moderasi',
                'auditable_id' => $review->getKey(),
            ]);
        }
    }

    public function test_admin_filters_reviews_by_rating_and_order_completion_period(): void
    {
        $admin = User::factory()->admin()->create();
        $matches = Review::factory()->create(['rating' => 5, 'komentar' => 'Ulasan yang cocok']);
        $outside = Review::factory()->create(['rating' => 5, 'komentar' => 'Ulasan di luar periode']);
        $wrongRating = Review::factory()->create(['rating' => 4, 'komentar' => 'Ulasan dengan rating berbeda']);

        foreach ([[$matches, '2026-12-09 23:59:59'], [$outside, '2026-12-10 00:00:00'], [$wrongRating, '2026-12-09 13:00:00']] as [$review, $time]) {
            OrderStatusHistory::factory()->create([
                'purchase_orders_id_purchase_order' => $review->purchase_orders_id_purchase_order,
                'ke' => OrderStatus::SELESAI->value,
                'waktu' => $time,
            ]);
        }

        $this->withoutVite();

        $this->actingAs($admin)->get(route('admin.reviews.index', [
            'rating' => 5,
            'mulai' => '2026-12-09',
            'akhir' => '2026-12-09',
        ]))->assertOk()
            ->assertSee('Ulasan yang cocok')
            ->assertDontSee('Ulasan di luar periode')
            ->assertDontSee('Ulasan dengan rating berbeda');
    }

    public function test_admin_delete_route_requires_a_reason_and_rejects_other_roles(): void
    {
        $admin = User::factory()->admin()->create();
        $buyer = User::factory()->buyer()->create();
        $review = Review::factory()->create();
        $index = route('admin.reviews.index');
        $delete = route('admin.reviews.destroy', $review);

        $this->actingAs($buyer)->get($index)->assertForbidden();
        $this->delete($delete, ['alasan' => 'Spam.'])->assertForbidden();

        $this->actingAs($admin)->from($index)->delete($delete)
            ->assertRedirect($index)->assertSessionHasErrors('alasan');
        $this->assertDatabaseHas('reviews', ['id_review' => $review->getKey()]);

        $this->delete($delete, ['alasan' => 'Spam.'])
            ->assertRedirect($index)->assertSessionHas('status');
        $this->assertDatabaseMissing('reviews', ['id_review' => $review->getKey()]);
    }
}
