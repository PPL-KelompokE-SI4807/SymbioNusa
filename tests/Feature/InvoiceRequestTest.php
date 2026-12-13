<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\VoidInvoiceRequest;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-10')]
class InvoiceRequestTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['web', 'auth'])->group(function (): void {
            Route::post('/_test/invoices', fn (StoreInvoiceRequest $request) => response()->json($request->validated()));
            Route::post('/_test/invoices/{invoice}/void', fn (VoidInvoiceRequest $request, Invoice $invoice) => response()->json($request->validated()));
        });
    }

    public function test_penerbitan_menerima_po_lolos_inspeksi_dan_mengabaikan_rincian_tagihan_dari_klien(): void
    {
        $po = PurchaseOrder::factory()->create(['status' => OrderStatus::LOLOS_INSPEKSI]);
        $seller = User::factory()->seller($po->seller)->create();

        $this->actingAs($seller)->postJson('/_test/invoices', [
            'purchase_orders_id_purchase_order' => $po->getKey(),
            'nomor' => 'INV-PALSU',
            'total' => 1,
            'jatuh_tempo' => '2000-01-01',
        ])->assertOk()->assertExactJson([
            'purchase_orders_id_purchase_order' => $po->getKey(),
        ]);
    }

    public function test_penerbitan_menolak_po_yang_tidak_memenuhi_syarat(): void
    {
        $po = PurchaseOrder::factory()->dikonfirmasi()->create();
        $seller = User::factory()->seller($po->seller)->create();
        $otherPo = PurchaseOrder::factory()->create(['status' => OrderStatus::LOLOS_INSPEKSI]);
        $field = 'purchase_orders_id_purchase_order';

        $this->actingAs($seller)->postJson('/_test/invoices')->assertJsonValidationErrors($field);
        $this->postJson('/_test/invoices', [$field => $otherPo->getKey()])
            ->assertJsonValidationErrors([$field => 'Purchase Order yang dipilih tidak tersedia.']);
        $this->postJson('/_test/invoices', [$field => $po->getKey()])
            ->assertJsonValidationErrors([$field => 'Purchase Order belum lolos inspeksi.']);

        $po = PurchaseOrder::factory()->create([
            'companies_id_seller' => $seller->id_company,
            'status' => OrderStatus::LOLOS_INSPEKSI,
        ]);
        Invoice::factory()->for($po, 'purchaseOrder')->create();

        $this->postJson('/_test/invoices', [$field => $po->getKey()])
            ->assertJsonValidationErrors([$field => 'Invoice untuk Purchase Order ini sudah diterbitkan.']);
    }

    public function test_buyer_tidak_bisa_meminta_penerbitan_invoice(): void
    {
        $this->actingAs(User::factory()->buyer()->create())
            ->postJson('/_test/invoices')
            ->assertForbidden();
    }

    public function test_void_memerlukan_alasan_dan_otorisasi_seller_pemilik(): void
    {
        $invoice = Invoice::factory()->create();
        $seller = User::factory()->seller($invoice->purchaseOrder?->seller)->create();
        $outsider = User::factory()->seller()->create();
        $url = '/_test/invoices/'.$invoice->getKey().'/void';

        $this->actingAs($outsider)->postJson($url, ['alasan' => 'Salah tagih.'])->assertForbidden();
        $this->actingAs($seller)->postJson($url, ['alasan' => '   '])->assertJsonValidationErrors('alasan');
        $this->postJson($url, ['alasan' => str_repeat('a', 501)])->assertJsonValidationErrors('alasan');
        $this->postJson($url, ['alasan' => 'Salah tagih.'])->assertOk()->assertExactJson(['alasan' => 'Salah tagih.']);
    }
}
