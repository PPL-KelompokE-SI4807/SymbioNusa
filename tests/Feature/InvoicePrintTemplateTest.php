<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\Invoice;
use App\Models\OrderStatusHistory;
use App\Models\PurchaseOrder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-10')]
class InvoicePrintTemplateTest extends TestCase
{
    use DatabaseTransactions;

    public function test_templat_cetak_memakai_nominal_tersimpan_dan_rincian_po(): void
    {
        $po = PurchaseOrder::factory()->invoiced()->create();
        $invoice = Invoice::factory()->for($po, 'purchaseOrder')->create([
            'total' => '8421.25',
            'jatuh_tempo' => '2026-11-14',
        ]);
        OrderStatusHistory::factory()->for($po, 'purchaseOrder')->create([
            'ke' => OrderStatus::INVOICED->value,
            'waktu' => '2026-11-11 09:00:00',
        ]);

        $this->view('invoices.pdf', compact('invoice', 'po'))
            ->assertSee($invoice->nomor)
            ->assertSee($po->formattedNumber())
            ->assertSee($po->seller->nama)
            ->assertSee($po->buyer->nama)
            ->assertSee($po->rfqContract->listing->judul)
            ->assertSee('11 Nov 2026')
            ->assertSee('14 Nov 2026')
            ->assertSee('2.000,00 kg')
            ->assertSee('Rp 3.500,00')
            ->assertSee('Rp 8.421,25')
            ->assertDontSee('Rp 7.000.000');
    }

    public function test_templat_cetak_invoice_lama_menampilkan_tanggal_yang_tidak_tersedia(): void
    {
        $invoice = Invoice::factory()->dibayar()->create(['jatuh_tempo' => null]);
        $po = $invoice->purchaseOrder;

        $this->view('invoices.pdf', compact('invoice', 'po'))
            ->assertSee('Tanggal terbit tidak tersedia')
            ->assertSee('Tanpa jatuh tempo')
            ->assertSee('Dibayar');
    }
}
