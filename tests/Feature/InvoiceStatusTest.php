<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\OrderStatus;
use App\Models\Invoice;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-10')]
class InvoiceStatusTest extends TestCase
{
    use DatabaseTransactions;

    public function test_factory_invoice_terbit_menghubungkan_po_yang_sudah_ditagih(): void
    {
        $invoice = Invoice::factory()->terbit()->create();
        $po = $invoice->purchaseOrder;

        $this->assertNotNull($po);
        $this->assertSame(OrderStatus::INVOICED, $po->status);
        $this->assertTrue($invoice->is($po->invoice));
        $this->assertSame(InvoiceStatus::TERBIT, $invoice->invoiceStatus());
    }

    #[DataProvider('statuses')]
    public function test_status_invoice_tersimpan_dapat_dibaca_sebagai_enum_dan_string(
        string $storedStatus,
        InvoiceStatus $status,
        string $label,
        string $badge,
    ): void {
        $invoice = Invoice::factory()->create(['status' => $storedStatus])->refresh();

        $this->assertSame($storedStatus, $invoice->status);
        $this->assertSame($status, $invoice->invoiceStatus());
        $this->assertSame($label, $status->label());
        $this->assertSame($badge, $status->badge());
    }

    public static function statuses(): array
    {
        return [
            'terbit' => ['TERBIT', InvoiceStatus::TERBIT, 'Menunggu Pembayaran', 'warning'],
            'dibayar' => ['DIBAYAR', InvoiceStatus::DIBAYAR, 'Dibayar', 'success'],
            'void' => ['VOID', InvoiceStatus::VOID, 'Void', 'neutral'],
        ];
    }
}
