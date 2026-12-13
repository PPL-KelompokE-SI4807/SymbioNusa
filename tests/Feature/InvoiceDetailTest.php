<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Invoice;
use App\Models\OrderStatusHistory;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-10')]
class InvoiceDetailTest extends TestCase
{
    use DatabaseTransactions;

    public function test_seller_dan_buyer_melihat_detail_invoice_dari_purchase_order(): void
    {
        $po = PurchaseOrder::factory()->invoiced()->create();
        $invoice = Invoice::factory()->for($po, 'purchaseOrder')->create(['total' => '8421.25']);
        $seller = User::factory()->seller($po->seller)->create();
        $buyer = User::factory()->buyer($po->buyer)->create();

        foreach ([
            ['ke' => OrderStatus::LOLOS_INSPEKSI->value, 'waktu' => '2026-11-10 09:00:00'],
            ['ke' => OrderStatus::INVOICED->value, 'waktu' => '2026-11-11 09:00:00'],
            ['ke' => OrderStatus::INVOICED->value, 'waktu' => '2026-11-12 09:00:00'],
        ] as $transition) {
            OrderStatusHistory::factory()->for($po, 'purchaseOrder')->create($transition);
        }

        $url = route('invoices.show', $invoice);

        foreach ([$seller, $buyer] as $user) {
            $this->actingAs($user)->get(route('po.show', $po))->assertOk()->assertSee($url);
            $this->get($url)
                ->assertOk()
                ->assertSee($invoice->nomor)
                ->assertSee('Rp 8.421,25')
                ->assertSee('11 Nov 2026')
                ->assertDontSee('12 Nov 2026');
        }
    }

    public function test_detail_invoice_void_tetap_tersedia_dan_menampilkan_ketiadaan_tanggal_lama(): void
    {
        $po = PurchaseOrder::factory()->invoiced()->create();
        $invoice = Invoice::factory()->void()->for($po, 'purchaseOrder')->create(['jatuh_tempo' => null]);
        $buyer = User::factory()->buyer($po->buyer)->create();

        $this->actingAs($buyer)->get(route('invoices.show', $invoice))
            ->assertOk()
            ->assertSee('Void')
            ->assertSee('Tanggal terbit tidak tersedia')
            ->assertSee('Tanpa jatuh tempo');
    }

    public function test_detail_invoice_menolak_perusahaan_lain_dan_admin(): void
    {
        $invoice = Invoice::factory()->create();

        foreach ([User::factory()->buyer()->create(), User::factory()->seller()->create(), User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)->get(route('invoices.show', $invoice))->assertForbidden();
        }
    }
}
