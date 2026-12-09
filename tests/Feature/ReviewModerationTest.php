<?php

namespace Tests\Feature;

use App\Models\Review;
use App\Models\User;
use App\Services\Review\ReviewModerationService;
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
}
