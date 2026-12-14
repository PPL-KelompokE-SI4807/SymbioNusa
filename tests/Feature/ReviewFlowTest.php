<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\PurchaseOrder;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-19')]
class ReviewFlowTest extends TestCase
{
    use DatabaseTransactions;

    private const RATINGS = ['rating_mutu' => 2, 'rating_ketepatan' => 4, 'rating_komunikasi' => 5];

    public function test_buyer_submits_and_edits_from_the_purchase_order_then_can_only_view(): void
    {
        $this->withoutVite();
        $start = now()->setMicrosecond(0);
        $this->travelTo($start);
        $order = PurchaseOrder::factory()->create(['status' => OrderStatus::SELESAI]);
        $buyer = User::factory()->buyer($order->buyer)->create();
        $create = route('reviews.create', $order);

        $this->actingAs($buyer)->get(route('po.show', $order))->assertOk()->assertSee($create);
        $this->get($create)->assertOk()->assertSee('Kirim Ulasan');
        $this->from($create)->post(route('reviews.store', $order), self::RATINGS + ['komentar' => 'Barang sesuai.'])
            ->assertRedirect();

        $review = Review::query()->where('purchase_orders_id_purchase_order', $order->getKey())->sole();
        $show = route('reviews.show', $review);
        $update = route('reviews.update', $review);
        $this->assertSame(4, $review->rating);
        $this->get($create)->assertRedirect($show);
        $this->get(route('reviews.index'))->assertOk()->assertSee('Dapat disunting')->assertSee($show);
        $this->get($show)->assertOk()->assertSee('Simpan Perubahan');
        $this->from($show)->put($update, ['rating_mutu' => 6])->assertSessionHasErrors('rating_mutu');

        $this->travelTo($start->copy()->addDays(7));
        $this->put($update, self::RATINGS + ['komentar' => 'Pengiriman tepat waktu.'])->assertRedirect($show);
        $this->assertSame('Pengiriman tepat waktu.', $review->refresh()->komentar);

        $this->travelTo($start->copy()->addDays(7)->addSecond());
        $this->get(route('reviews.index'))->assertOk()->assertSee('Terkunci');
        $this->get($show)->assertOk()->assertSee('Lihat Ulasan')->assertDontSee('Simpan Perubahan');
        $this->put($update, self::RATINGS)->assertForbidden();
    }

    public function test_seller_can_submit_but_cannot_see_a_buyers_review_and_other_companies_cannot_access_it(): void
    {
        $this->withoutVite();
        $review = Review::factory()->create(['komentar' => 'Komentar ulasan Buyer.']);
        $order = $review->purchaseOrder;
        $seller = User::factory()->seller($order->seller)->create();
        $outsider = User::factory()->buyer()->create();
        $incomplete = PurchaseOrder::factory()->create([
            'companies_id_seller' => $seller->id_company,
            'status' => OrderStatus::DITERIMA,
        ]);

        $this->actingAs($outsider)->get(route('reviews.index'))->assertOk()->assertDontSee($order->formattedNumber());
        $this->get(route('reviews.create', $order))->assertForbidden();
        $this->post(route('reviews.store', $order), self::RATINGS)->assertForbidden();
        $this->get(route('reviews.show', $review))->assertForbidden();
        $this->put(route('reviews.update', $review), self::RATINGS)->assertForbidden();

        $this->actingAs($seller)->get(route('po.show', $order))->assertOk()->assertSee(route('reviews.create', $order));
        $this->get(route('reviews.create', $order))->assertOk()->assertSee('Kirim Ulasan');
        $this->get(route('reviews.show', $review))->assertForbidden();
        $this->post(route('reviews.store', $incomplete), self::RATINGS)->assertForbidden();
        $this->post(route('reviews.store', $order), self::RATINGS)->assertRedirect();
        $this->assertDatabaseHas('reviews', [
            'purchase_orders_id_purchase_order' => $order->getKey(),
            'companies_id_company' => $seller->id_company,
        ]);
    }
}
