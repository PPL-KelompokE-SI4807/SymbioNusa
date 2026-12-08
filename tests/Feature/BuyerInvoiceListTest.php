<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-10')]
class BuyerInvoiceListTest extends TestCase
{
    use DatabaseTransactions;

    public function test_buyer_hanya_melihat_invoice_perusahaannya_dan_tautan_bayar_yang_berlaku(): void
    {
        $buyer = User::factory()->buyer()->create();
        $invoice = Invoice::factory()->terbit()->create([
            'purchase_orders_id_purchase_order' => PurchaseOrder::factory()->invoiced()->state([
                'companies_id_buyer' => $buyer->id_company,
            ]),
        ]);
        $voided = Invoice::factory()->void()->create([
            'purchase_orders_id_purchase_order' => PurchaseOrder::factory()->invoiced()->state([
                'companies_id_buyer' => $buyer->id_company,
            ]),
        ]);
        $outside = Invoice::factory()->create();
        Payment::factory()->menunggu()->for($invoice)->create();

        $this->actingAs($buyer)->get(route('buyer.invoices.manage'))
            ->assertOk()
            ->assertSee('dash-kaca')
            ->assertSee(route('buyer.invoices.index'))
            ->assertSee(route('invoices.show', $invoice))
            ->assertSee(route('buyer.invoices.pay', $invoice))
            ->assertSee('Ganti Bukti')
            ->assertSee(route('invoices.show', $voided))
            ->assertDontSee(route('buyer.invoices.pay', $voided))
            ->assertDontSee($outside->nomor);
    }

    public function test_akun_keduanya_mengikuti_peran_aktif_untuk_melihat_invoice_buyer(): void
    {
        $company = Company::factory()->buyer()->create(['tipe' => Company::TYPE_BOTH]);
        $seller = User::factory()->seller($company)->create();
        $invoice = Invoice::factory()->terbit()->create([
            'purchase_orders_id_purchase_order' => PurchaseOrder::factory()->invoiced()->state([
                'companies_id_buyer' => $company->id_company,
            ]),
        ]);

        $this->actingAs($seller)->get(route('buyer.invoices.manage'))->assertForbidden();
        $this->withSession(['active_role' => 'BUYER'])->get(route('buyer.invoices.manage'))
            ->assertOk()
            ->assertSee(route('invoices.show', $invoice))
            ->assertDontSee(route('buyer.invoices.pay', $invoice));
    }
}
