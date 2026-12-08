<?php

namespace Tests\Feature;

use App\Enums\InvoiceStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentVerificationStatus;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use App\Services\Invoice\InvoiceService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-10')]
class InvoiceVoidTest extends TestCase
{
    use DatabaseTransactions;

    public function test_void_menyimpan_audit_dan_mempertahankan_invoice_serta_status_po(): void
    {
        $invoice = Invoice::factory()->terbit()->create();
        $seller = User::factory()->seller($invoice->purchaseOrder?->seller)->create();
        Payment::factory()->ditolak()->for($invoice)->create();

        $service = app(InvoiceService::class);
        $voided = $service->void($invoice, $seller, '  PO salah ditagih.  ');

        $this->assertSame($invoice->id_invoice, $voided->id_invoice);
        $this->assertSame(InvoiceStatus::VOID, $invoice->refresh()->invoiceStatus());
        $this->assertSame(OrderStatus::INVOICED, $invoice->purchaseOrder?->status);
        $this->assertDatabaseHas('audit_logs', [
            'users_id_user' => $seller->id_user,
            'aksi' => 'invoice.void',
            'auditable_type' => 'invoices',
            'auditable_id' => $invoice->id_invoice,
            'nilai_lama->status' => 'TERBIT',
            'nilai_baru->status' => 'VOID',
            'nilai_baru->alasan' => 'PO salah ditagih.',
        ]);
        $this->assertTrue(DB::table('audit_logs')
            ->where('aksi', 'invoice.void')
            ->where('auditable_id', $invoice->id_invoice)
            ->whereNotNull('waktu')
            ->exists());

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Hanya invoice belum dibayar yang dapat di-void.');
        $service->void($invoice, $seller, 'Coba ulang.');
    }

    #[DataProvider('blockingPaymentStatuses')]
    public function test_void_menolak_bukti_transfer_menunggu_dan_valid(PaymentVerificationStatus $status): void
    {
        $invoice = Invoice::factory()->terbit()->create();
        $seller = User::factory()->seller($invoice->purchaseOrder?->seller)->create();
        Payment::factory()->for($invoice)->create(['status_verifikasi' => $status]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Invoice memiliki bukti pembayaran yang menunggu verifikasi atau sudah valid.');

        app(InvoiceService::class)->void($invoice, $seller, 'Salah tagih.');
    }

    /** @return array<string, array{PaymentVerificationStatus}> */
    public static function blockingPaymentStatuses(): array
    {
        return [
            'menunggu' => [PaymentVerificationStatus::MENUNGGU],
            'valid' => [PaymentVerificationStatus::VALID],
        ];
    }

    public function test_void_menolak_invoice_yang_sudah_dibayar(): void
    {
        $invoice = Invoice::factory()->dibayar()->create();
        $seller = User::factory()->seller($invoice->purchaseOrder?->seller)->create();

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Hanya invoice belum dibayar yang dapat di-void.');

        app(InvoiceService::class)->void($invoice, $seller, 'Salah tagih.');
    }

    public function test_void_menolak_seller_dari_perusahaan_lain(): void
    {
        $invoice = Invoice::factory()->terbit()->create();
        $seller = User::factory()->seller()->create();

        $this->expectException(AuthorizationException::class);

        app(InvoiceService::class)->void($invoice, $seller, 'Salah tagih.');
    }
}
