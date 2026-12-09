<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\OrderStatus;
use App\Models\Invoice;
use App\Models\OrderStatusHistory;
use App\Models\PurchaseOrder;
use App\Models\User;
use Carbon\CarbonImmutable;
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

    public function test_rekap_menggunakan_batas_hari_wib_dan_memasukkan_invoice_tanpa_tempo_hanya_ke_total(): void
    {
        $seller = User::factory()->seller()->create();
        foreach ([
            ['2026-12-09', '100.25', InvoiceStatus::TERBIT],
            ['2026-12-10', '200.50', InvoiceStatus::TERBIT],
            ['2026-12-08', '300.30', InvoiceStatus::TERBIT],
            ['2026-12-06', '400.40', InvoiceStatus::TERBIT],
            ['2026-12-05', '500.50', InvoiceStatus::TERBIT],
            [null, '600.60', InvoiceStatus::TERBIT],
            ['2026-12-05', '700.70', InvoiceStatus::DIBAYAR],
            [null, '123.45', InvoiceStatus::DIBAYAR],
            ['2026-12-05', '800.80', InvoiceStatus::VOID],
        ] as [$due, $total, $status]) {
            Invoice::factory()->create([
                'purchase_orders_id_purchase_order' => PurchaseOrder::factory()->invoiced()->state([
                    'companies_id_seller' => $seller->id_company,
                ]),
                'jatuh_tempo' => $due,
                'total' => $total,
                'status' => $status->value,
            ]);
        }
        Invoice::factory()->terbit()->create(['jatuh_tempo' => '2026-12-05']);
        Invoice::factory()->dibayar()->create(['total' => '9999.99']);

        $this->travelTo(CarbonImmutable::parse('2026-12-08 17:05:00', 'UTC'), function () use ($seller): void {
            $this->actingAs($seller)->get(route('seller.invoices.manage', ['status' => 'TERBIT']))
                ->assertOk()
                ->assertViewHas('today', '2026-12-09')
                ->assertViewHas('aging', [
                    'upcoming' => ['count' => 2, 'total' => '300.75'],
                    'late_short' => ['count' => 2, 'total' => '700.70'],
                    'late_long' => ['count' => 1, 'total' => '500.50'],
                    'paid' => ['count' => 2, 'total' => '824.15'],
                    'unpaid' => ['count' => 6, 'total' => '2102.55'],
                ])
                ->assertSee('Rekap Umur Tagihan')
                ->assertSee('Lunas')
                ->assertSee('Rp 824,15')
                ->assertSee('Rp 2.102,55')
                ->assertSee('Lewat jatuh tempo')
                ->assertSee('Tanpa jatuh tempo');
        });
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
