<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-10')]
class InvoiceFormTest extends TestCase
{
    use DatabaseTransactions;

    public function test_form_memuat_hanya_po_siap_tagih_milik_seller_dan_menampilkan_rinciannya(): void
    {
        $po = PurchaseOrder::factory()->create(['status' => OrderStatus::LOLOS_INSPEKSI]);
        $seller = User::factory()->seller($po->seller)->create();
        $notPassed = PurchaseOrder::factory()->dikonfirmasi()->create(['companies_id_seller' => $seller->id_company]);
        $otherPo = PurchaseOrder::factory()->create(['status' => OrderStatus::LOLOS_INSPEKSI]);
        $alreadyIssued = PurchaseOrder::factory()->create([
            'companies_id_seller' => $seller->id_company,
            'status' => OrderStatus::LOLOS_INSPEKSI,
        ]);
        Invoice::factory()->for($alreadyIssued, 'purchaseOrder')->create();

        $this->actingAs($seller)->get(route('seller.invoices.create', ['po' => $po->id_purchase_order]))
            ->assertOk()
            ->assertSee('dash-kaca')
            ->assertSee('kaca-backdrop')
            ->assertSee($po->formattedNumber())
            ->assertSee($po->buyer?->nama ?? '')
            ->assertSee('Rp 7.000.000,00')
            ->assertDontSee($notPassed->formattedNumber())
            ->assertDontSee($otherPo->formattedNumber())
            ->assertDontSee($alreadyIssued->formattedNumber());

        $this->get(route('po.show', $po))->assertOk()->assertSee('Terbitkan Invoice');
    }

    public function test_seller_dapat_menerbitkan_invoice_melalui_rute_form(): void
    {
        $po = PurchaseOrder::factory()->create(['status' => OrderStatus::LOLOS_INSPEKSI]);
        $seller = User::factory()->seller($po->seller)->create();

        $this->actingAs($seller)->post(route('seller.invoices.store'), [
            'purchase_orders_id_purchase_order' => $po->id_purchase_order,
            'total' => '1.00',
        ])->assertRedirectToRoute('seller.invoices.manage')->assertSessionHas('success');

        $this->assertDatabaseHas('invoices', [
            'purchase_orders_id_purchase_order' => $po->id_purchase_order,
            'total' => '7000000.00',
        ]);
    }

    public function test_rute_penerbitan_menolak_buyer(): void
    {
        $this->actingAs(User::factory()->buyer()->create())
            ->get(route('seller.invoices.create'))
            ->assertForbidden();

        $this->post(route('seller.invoices.store'))->assertForbidden();
    }
}
