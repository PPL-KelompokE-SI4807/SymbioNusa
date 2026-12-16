<?php

namespace Tests\Browser;

use App\Enums\OrderStatus;
use App\Models\PurchaseOrder;
use App\Models\Review;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\BuildsFulfillmentFixtures;
use Tests\DuskTestCase;

#[Group('SYM-19')]
class Pbi15Test extends DuskTestCase
{
    use BuildsFulfillmentFixtures;

    public function test_dsk_pbi15_001_buyer_rates_seller_and_sees_history(): void
    {
        $order = PurchaseOrder::factory()->create(['status' => OrderStatus::SELESAI]);
        $buyer = $this->makeActor('BUYER', $order->buyer);

        $this->browse(function (Browser $browser) use ($order, $buyer): void {
            $this->signInActor($browser, $buyer);
            $browser->visitRoute('reviews.create', $order);
            foreach (['rating_mutu' => 5, 'rating_ketepatan' => 4, 'rating_komunikasi' => 3] as $key => $rating) {
                $browser->click("input[name='$key'][value='$rating'] + span");
            }
            $browser->type('#komentar', 'Material sesuai pesanan.')->press('Kirim Ulasan')
                ->waitForText('Ulasan berhasil dikirim.')->refresh()->assertInputValue('komentar', 'Material sesuai pesanan.')
                ->visitRoute('reviews.index')->assertSee($order->formattedNumber());
        });

        $review = Review::where('purchase_orders_id_purchase_order', $order->getKey())->sole();
        $this->assertSame($order->companies_id_seller, $review->companies_id_target_company);
        $this->assertSame([5, 4, 3, 4], [$review->rating_mutu, $review->rating_ketepatan, $review->rating_komunikasi, $review->rating]);
    }

    public function test_dsk_pbi15_005_paid_order_cannot_be_reviewed(): void
    {
        $order = PurchaseOrder::factory()->create(['status' => OrderStatus::DIBAYAR]);
        $buyer = $this->makeActor('BUYER', $order->buyer);

        $this->browse(function (Browser $browser) use ($order, $buyer): void {
            $this->signInActor($browser, $buyer);
            $browser->visitRoute('reviews.create', $order)->assertSee('403')->assertMissing('#komentar');
        });
        $this->assertDatabaseMissing('reviews', ['purchase_orders_id_purchase_order' => $order->getKey()]);
    }
}
