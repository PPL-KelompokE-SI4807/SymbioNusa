<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Invoice;
use App\Models\OrderStatusHistory;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Pagination\LengthAwarePaginator;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-10')]
class SellerInvoiceListTest extends TestCase
{
    use DatabaseTransactions;

    public function test_daftar_hanya_memuat_invoice_seller_dan_membatasi_20_baris_per_halaman(): void
    {
        $po = PurchaseOrder::factory()->invoiced()->create();
        $seller = User::factory()->seller($po->seller)->create();
        $outside = Invoice::factory()->create(['nomor' => 'INV-OTHER-COMPANY']);
        Invoice::factory()->count(21)->create([
            'purchase_orders_id_purchase_order' => PurchaseOrder::factory()->invoiced()->state([
                'companies_id_seller' => $seller->id_company,
            ]),
        ]);

        $response = $this->actingAs($seller)->get(route('seller.invoices.manage'))
            ->assertOk()
            ->assertSee(route('seller.invoices.create'))
            ->assertSee(route('seller.invoices.index'))
            ->assertDontSee($outside->nomor);

        $response->assertViewHas('invoices', fn (LengthAwarePaginator $invoices) => $invoices->count() === 20 && $invoices->total() === 21);

        $this->get(route('seller.invoices.manage', ['page' => 2]))
            ->assertViewHas('invoices', fn (LengthAwarePaginator $invoices) => $invoices->count() === 1);
    }

    public function test_daftar_menerapkan_pencarian_dan_filter_buyer_status_serta_periode_terbit(): void
    {
        $po = PurchaseOrder::factory()->invoiced()->create();
        $seller = User::factory()->seller($po->seller)->create();
        $matches = Invoice::factory()->dibayar()->for($po, 'purchaseOrder')->create(['nomor' => 'INV-FILTER-PAID']);
        OrderStatusHistory::factory()->for($po, 'purchaseOrder')->create([
            'ke' => OrderStatus::INVOICED->value,
            'waktu' => '2026-11-25 09:00:00',
        ]);

        $otherPo = PurchaseOrder::factory()->invoiced()->create(['companies_id_seller' => $seller->id_company]);
        $legacy = Invoice::factory()->dibayar()->for($otherPo, 'purchaseOrder')->create(['nomor' => 'INV-FILTER-LEGACY']);

        $this->actingAs($seller)->get(route('seller.invoices.manage', ['q' => $po->formattedNumber()]))
            ->assertOk()->assertSee($matches->nomor)->assertDontSee($legacy->nomor);

        $this->get(route('seller.invoices.manage', [
            'q' => 'INV-FILTER',
            'status' => 'DIBAYAR',
            'buyer' => $po->companies_id_buyer,
            'period' => '2026-11',
        ]))->assertOk()->assertSee($matches->nomor)->assertDontSee($legacy->nomor);

        $this->get(route('seller.invoices.manage', ['period' => '2026-12']))
            ->assertOk()->assertSee('Tidak ada invoice yang cocok')->assertDontSee($matches->nomor);
    }

    public function test_daftar_seller_menolak_buyer_dan_filter_tidak_valid(): void
    {
        $this->actingAs(User::factory()->buyer()->create())
            ->get(route('seller.invoices.manage'))
            ->assertForbidden();

        $this->actingAs(User::factory()->seller()->create())
            ->getJson(route('seller.invoices.manage', ['status' => 'INVALID', 'period' => '2026-13']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status', 'period']);
    }
}
