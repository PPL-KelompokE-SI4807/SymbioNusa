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

    public function test_seller_melakukan_void_melalui_form_dan_meninggalkan_audit(): void
    {
        config(['invoices.void_enabled' => true]);
        $invoice = Invoice::factory()->terbit()->create();
        $seller = User::factory()->seller($invoice->purchaseOrder?->seller)->create();
        $list = route('seller.invoices.manage');
        $action = route('seller.invoices.void', $invoice);

        $this->actingAs($seller)->get($list)->assertOk()->assertSee($action)->assertSee('Alasan void');
        $this->from($list)->post($action)->assertRedirect($list)->assertSessionHasErrors('alasan');
        $this->from($list)->post($action, ['alasan' => str_repeat('a', 501)])
            ->assertRedirect($list)->assertSessionHasErrors('alasan');
        $this->assertSame(InvoiceStatus::TERBIT, $invoice->refresh()->invoiceStatus());

        $this->from($list)->post($action, ['alasan' => 'Salah tagih.'])
            ->assertRedirect($list)->assertSessionHas('success');

        $this->assertSame(InvoiceStatus::VOID, $invoice->refresh()->invoiceStatus());
        $this->assertSame(OrderStatus::INVOICED, $invoice->purchaseOrder?->status);
        $this->assertDatabaseHas('audit_logs', [
            'users_id_user' => $seller->id_user,
            'aksi' => 'invoice.void',
            'auditable_type' => 'invoices',
            'auditable_id' => $invoice->id_invoice,
            'nilai_lama->status' => 'TERBIT',
            'nilai_baru->status' => 'VOID',
            'nilai_baru->alasan' => 'Salah tagih.',
        ]);
        $this->from($list)->post($action, ['alasan' => 'Coba ulang.'])
            ->assertRedirect($list)->assertSessionHasErrors('invoice');
        $this->assertSame(1, DB::table('audit_logs')->where('aksi', 'invoice.void')
            ->where('auditable_id', $invoice->id_invoice)->count());
    }

    public function test_route_void_menolak_seller_lintas_perusahaan(): void
    {
        config(['invoices.void_enabled' => true]);
        $invoice = Invoice::factory()->terbit()->create();

        $this->actingAs(User::factory()->seller()->create())
            ->post(route('seller.invoices.void', $invoice), ['alasan' => 'Salah tagih.'])
            ->assertForbidden();
        $this->assertSame(InvoiceStatus::TERBIT, $invoice->refresh()->invoiceStatus());
    }

    #[DataProvider('blockingPaymentStatuses')]
    public function test_route_void_menolak_invoice_dengan_bukti_yang_memblokir(PaymentVerificationStatus $status): void
    {
        config(['invoices.void_enabled' => true]);
        $invoice = Invoice::factory()->terbit()->create();
        $seller = User::factory()->seller($invoice->purchaseOrder?->seller)->create();
        $payment = Payment::factory()->for($invoice)->create(['status_verifikasi' => $status]);

        $this->actingAs($seller)->from(route('seller.invoices.manage'))
            ->post(route('seller.invoices.void', $invoice), ['alasan' => 'Salah tagih.'])
            ->assertRedirect(route('seller.invoices.manage'))
            ->assertSessionHasErrors('invoice');
        $this->assertSame(InvoiceStatus::TERBIT, $invoice->refresh()->invoiceStatus());
        $this->assertSame($status, $payment->refresh()->status_verifikasi);
        $this->assertDatabaseMissing('audit_logs', [
            'aksi' => 'invoice.void',
            'auditable_id' => $invoice->id_invoice,
        ]);
    }

    public function test_void_tertutup_sampai_modul_pembayaran_siap(): void
    {
        $invoice = Invoice::factory()->terbit()->create();
        $seller = User::factory()->seller($invoice->purchaseOrder?->seller)->create();
        $action = route('seller.invoices.void', $invoice);

        $this->actingAs($seller)->get(route('seller.invoices.manage'))->assertOk()->assertDontSee($action);
        $this->post($action, ['alasan' => 'Salah tagih.'])->assertNotFound();
        $this->assertSame(InvoiceStatus::TERBIT, $invoice->refresh()->invoiceStatus());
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
