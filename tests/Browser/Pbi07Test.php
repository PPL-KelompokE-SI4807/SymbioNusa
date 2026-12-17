<?php

namespace Tests\Browser;

use App\Enums\OrderStatus;
use App\Enums\PaymentVerificationStatus;
use App\Models\Invoice;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\BuildsFulfillmentFixtures;
use Tests\DuskTestCase;

#[Group('SYM-11')]
class Pbi07Test extends DuskTestCase
{
    use BuildsFulfillmentFixtures;

    public function test_dsk_pbi07_001_valid_proof_enters_seller_queue(): void
    {
        $invoice = Invoice::factory()->create(['total' => 2000000]);
        $order = $invoice->purchaseOrder;
        $seller = $this->makeActor('SELLER', $order->seller);

        try {
            $this->browse(function (Browser $browser) use ($invoice, $seller): void {
                $this->submitProof($browser, $invoice, '2000000');
                $browser->waitForText('Menunggu Verifikasi')->refresh()->assertSee($invoice->nomor);
                $this->signInActor($browser, $seller);
                $browser->visitRoute('seller.invoices.index')->assertSee($invoice->nomor)->assertSee('Menunggu Verifikasi');
            });

            $payment = Payment::where('invoices_id_invoice', $invoice->getKey())->sole();
            $this->assertTrue(Storage::disk('local')->exists($payment->bukti_url));
            $this->assertSame(PaymentVerificationStatus::MENUNGGU, $payment->status_verifikasi);
            $this->assertSame(2000000.0, (float) $payment->nominal);
            $this->assertSame(OrderStatus::INVOICED, $order->refresh()->status);
        } finally {
            $paths = Payment::where('invoices_id_invoice', $invoice->getKey())
                ->whereNotNull('bukti_url')->pluck('bukti_url');
            foreach ($paths as $path) {
                Storage::disk('local')->delete($path);
            }
        }
    }

    public function test_dsk_pbi07_002_underpayment_is_rejected(): void
    {
        $invoice = Invoice::factory()->create(['total' => 2000000]);

        $this->browse(function (Browser $browser) use ($invoice): void {
            $this->submitProof($browser, $invoice, '1999999');
            $browser->waitForText('harus sama persis dengan total tagihan invoice')
                ->assertRouteIs('buyer.invoices.pay', $invoice)->assertValue('#nominal', '1999999');
        });
        $this->assertDatabaseMissing('payments', ['invoices_id_invoice' => $invoice->getKey()]);
        $this->assertSame(OrderStatus::INVOICED, $invoice->purchaseOrder->refresh()->status);
    }

    private function submitProof(Browser $browser, Invoice $invoice, string $amount): void
    {
        $buyer = $this->makeActor('BUYER', $invoice->purchaseOrder->buyer);
        $this->signInActor($browser, $buyer);
        $proof = storage_path('framework/dusk-pilot/'.$invoice->getKey().'-A.pdf');
        $pdf = Pdf::loadHTML('<p>Bukti transfer sintetis Mitra Uji</p>')->output();
        file_put_contents($proof, str_pad($pdf, 80 * 1024));
        try {
            $browser->visitRoute('buyer.invoices.pay', $invoice)
                ->assertValue('#tgl_transfer', today()->toDateString())->assertValue('#nominal', '2000000')
                ->type('#nominal', $amount)->type('#bank_asal', 'Uji')
                ->type('#nomor_rekening_asal', '000123')->type('#nama_rekening_asal', 'Mitra Uji')
                ->attach('#bukti', $proof)->press('Kirim untuk Verifikasi');
        } finally {
            unlink($proof);
        }
    }
}
