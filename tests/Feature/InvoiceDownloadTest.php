<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-10')]
class InvoiceDownloadTest extends TestCase
{
    use DatabaseTransactions;

    public function test_seller_dan_buyer_terkait_dapat_mengunduh_pdf(): void
    {
        $invoice = Invoice::factory()->terbit()->create(['nomor' => 'INV-2026-0012']);
        $seller = User::factory()->seller($invoice->purchaseOrder?->seller)->create();
        $buyer = User::factory()->buyer($invoice->purchaseOrder?->buyer)->create();
        $filename = 'invoice-INV-2026-0012.pdf';
        $url = route('invoices.download', $invoice);

        foreach ([[$seller, 'seller.invoices.manage'], [$buyer, 'buyer.invoices.manage']] as [$user, $list]) {
            $this->actingAs($user)->get(route($list))->assertOk()->assertSee('Unduh PDF')->assertSee($url);
            $this->get(route('invoices.show', $invoice))->assertOk()->assertSee($url);
            $download = $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertDownload($filename);
            $pdf = (string) $download->getContent();
            $this->assertStringStartsWith('%PDF-', $pdf);
            $this->assertStringContainsString('%%EOF', $pdf);
        }
    }

    public function test_pdf_menolak_perusahaan_lain_dan_invoice_void(): void
    {
        $invoice = Invoice::factory()->terbit()->create();
        $url = route('invoices.download', $invoice);

        $this->actingAs(User::factory()->seller()->create())->get($url)->assertForbidden();
        $this->actingAs(User::factory()->buyer()->create())->get($url)->assertForbidden();

        $void = Invoice::factory()->void()->create();
        $this->actingAs(User::factory()->seller($void->purchaseOrder?->seller)->create())
            ->get(route('invoices.download', $void))->assertForbidden();
    }
}
