<?php

namespace Tests\Browser;

use App\Models\Company;
use App\Models\CompanyDocument;
use App\Models\DocumentVerification;
use App\Models\Inspection;
use App\Models\PurchaseOrder;
use App\Models\RfqContract;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Pages\LoginPage;
use Tests\Browser\Pages\Pbi17Page;
use Tests\DuskTestCase;

#[Group('SYM-21')]
class Pbi17Test extends DuskTestCase
{
    public function test_dsk_pbi17_011_inspector_can_approve_document_verification_with_full_checklist(): void
    {
        [$inspector, $password] = $this->createInspector('Inspector PBI17 Setuju');
        [$verification, $purchaseOrder, $inspection, $sellerCompany] = $this->createVerificationFixture(
            inspector: $inspector,
            status: DocumentVerification::STATUS_MENUNGGU,
            withNonB3Document: true,
            withInspection: true,
        );

        $detailPath = '/inspector/verifikasi-dokumen/'.$verification->id_document_verification;

        $this->browse(function (Browser $browser) use ($inspector, $password, $verification, $purchaseOrder, $sellerCompany, $detailPath): void {
            $browser->visit(new LoginPage)->signIn($inspector->email, $password);

            $browser->visit(new Pbi17Page)
                ->filterByStatus(DocumentVerification::STATUS_MENUNGGU)
                ->assertSee('PO #'.$purchaseOrder->id_purchase_order)
                ->assertSee($sellerCompany->nama)
                ->openVerification($verification)
                ->assertSee('SURAT_NON_B3')
                ->assertSee('Menunggu Verifikasi')
                ->checkAllChecklistItems()
                ->submitApproval()
                ->waitForLocation('/inspector/verifikasi-dokumen')
                ->assertSee('Dokumen legalitas dan bukti listing berhasil disetujui.')
                ->visit($detailPath)
                ->waitForText('Checklist Verifikasi')
                ->refresh()
                ->waitForText('Checklist Verifikasi')
                ->assertSee('Disetujui')
                ->assertSee('Verifikasi dokumen telah diselesaikan dengan status Disetujui.')
                ->assertMissing('button[type="submit"][name="status"][value="'.DocumentVerification::STATUS_SETUJU.'"]');
        });

        $verification->refresh();
        $inspection?->refresh();

        $this->assertSame(DocumentVerification::STATUS_SETUJU, $verification->status);
        $this->assertNull($verification->alasan);
        $this->assertIsArray($verification->checklist);
        foreach (array_keys(DocumentVerification::CHECKLIST_ITEMS) as $key) {
            $this->assertEquals('1', $verification->checklist[$key] ?? null);
        }
        $this->assertSame(Inspection::STATUS_DIPROSES, $inspection?->status);
    }

    public function test_dsk_pbi17_012_inspector_can_reject_document_verification_with_reason(): void
    {
        [$inspector, $password] = $this->createInspector('Inspector PBI17 Tolak');
        [$verification, $purchaseOrder, $inspection] = $this->createVerificationFixture(
            inspector: $inspector,
            status: DocumentVerification::STATUS_MENUNGGU,
            withInspection: true,
        );

        $detailPath = '/inspector/verifikasi-dokumen/'.$verification->id_document_verification;
        $reason = 'Surat kabur dan tanda tangan tidak terbaca.';

        $this->browse(function (Browser $browser) use ($inspector, $password, $purchaseOrder, $detailPath, $reason): void {
            $browser->visit(new LoginPage)->signIn($inspector->email, $password);

            $browser->visit($detailPath)
                ->waitForText('Checklist Verifikasi')
                ->assertSee('PO #'.$purchaseOrder->id_purchase_order)
                ->clear('#alasan')
                ->type('#alasan', $reason)
                ->click('button[type="submit"][name="status"][value="'.DocumentVerification::STATUS_DITOLAK.'"]')
                ->waitForLocation('/inspector/verifikasi-dokumen')
                ->assertSee('Verifikasi dokumen ditolak dengan catatan yang telah disimpan.')
                ->visit($detailPath)
                ->waitForText('Checklist Verifikasi')
                ->refresh()
                ->waitForText('Checklist Verifikasi')
                ->assertSee('Ditolak')
                ->assertInputValue('#alasan', $reason)
                ->assertMissing('button[type="submit"][name="status"][value="'.DocumentVerification::STATUS_DITOLAK.'"]');
        });

        $verification->refresh();
        $inspection?->refresh();

        $this->assertSame(DocumentVerification::STATUS_DITOLAK, $verification->status);
        $this->assertSame($reason, $verification->alasan);
        $this->assertSame(Inspection::STATUS_DIPROSES, $inspection?->status);
    }

    public function test_dsk_pbi17_013_rejection_without_reason_is_blocked(): void
    {
        [$inspector, $password] = $this->createInspector('Inspector PBI17 Tanpa Alasan');
        [$verification] = $this->createVerificationFixture(
            inspector: $inspector,
            status: DocumentVerification::STATUS_MENUNGGU,
        );

        $detailPath = '/inspector/verifikasi-dokumen/'.$verification->id_document_verification;

        $this->browse(function (Browser $browser) use ($inspector, $password, $detailPath): void {
            $browser->visit(new LoginPage)->signIn($inspector->email, $password);

            $browser->visit($detailPath)
                ->waitForText('Checklist Verifikasi')
                ->clear('#alasan')
                ->click('button[type="submit"][name="status"][value="'.DocumentVerification::STATUS_DITOLAK.'"]')
                ->waitForText('Catatan penolakan wajib diisi jika verifikasi ditolak.')
                ->assertPathIs($detailPath)
                ->assertSee('Mohon periksa kembali isian form verifikasi:');
        });

        $verification->refresh();

        $this->assertSame(DocumentVerification::STATUS_MENUNGGU, $verification->status);
        $this->assertNull($verification->alasan);
    }

    public function test_dsk_pbi17_029_other_inspector_is_forbidden_from_viewing_verification(): void
    {
        [$ownerInspector] = $this->createInspector('Inspector Pemilik');
        [$otherInspector, $otherPassword] = $this->createInspector('Inspector Lain');
        [$verification] = $this->createVerificationFixture(
            inspector: $ownerInspector,
            status: DocumentVerification::STATUS_MENUNGGU,
        );

        $detailPath = '/inspector/verifikasi-dokumen/'.$verification->id_document_verification;

        $this->browse(function (Browser $browser) use ($otherInspector, $otherPassword, $detailPath): void {
            $browser->visit(new LoginPage)->signIn($otherInspector->email, $otherPassword);

            $browser->visit($detailPath)
                ->assertSee('403')
                ->assertDontSee('Checklist Verifikasi');
        });

        $verification->refresh();

        $this->assertSame(DocumentVerification::STATUS_MENUNGGU, $verification->status);
        $this->assertSame($ownerInspector->id_user, $verification->users_id_user);
    }

    public function test_dsk_pbi17_001_inspector_can_filter_verifications_by_status(): void
    {
        [$inspector, $password] = $this->createInspector('Inspector PBI17 Filter');
        [, $pendingPo] = $this->createVerificationFixture($inspector, DocumentVerification::STATUS_MENUNGGU);
        [, $approvedPo] = $this->createVerificationFixture($inspector, DocumentVerification::STATUS_SETUJU);
        [, $rejectedPo] = $this->createVerificationFixture($inspector, DocumentVerification::STATUS_DITOLAK);

        $this->browse(function (Browser $browser) use ($inspector, $password, $pendingPo, $approvedPo, $rejectedPo): void {
            $browser->visit(new LoginPage)->signIn($inspector->email, $password);

            $browser->visit(new Pbi17Page)
                ->filterByStatus(DocumentVerification::STATUS_MENUNGGU)
                ->assertSee('PO #'.$pendingPo->id_purchase_order)
                ->assertDontSee('PO #'.$approvedPo->id_purchase_order)
                ->assertDontSee('PO #'.$rejectedPo->id_purchase_order)
                ->filterByStatus(DocumentVerification::STATUS_SETUJU)
                ->assertSee('PO #'.$approvedPo->id_purchase_order)
                ->assertDontSee('PO #'.$pendingPo->id_purchase_order)
                ->assertDontSee('PO #'.$rejectedPo->id_purchase_order)
                ->filterByStatus(DocumentVerification::STATUS_DITOLAK)
                ->assertSee('PO #'.$rejectedPo->id_purchase_order)
                ->assertDontSee('PO #'.$pendingPo->id_purchase_order)
                ->assertDontSee('PO #'.$approvedPo->id_purchase_order);
        });
    }

    /**
     * @return array{0: User, 1: string}
     */
    private function createInspector(string $label): array
    {
        $password = Str::random(24);
        $inspector = User::query()->create([
            'nama' => $label.' '.Str::upper(Str::random(5)),
            'email' => Str::lower(Str::random(12)).'@example.test',
            'role' => 'INSPECTOR',
            'password_hash' => Hash::make($password),
            'status' => 'AKTIF',
        ]);

        return [$inspector, $password];
    }

    /**
     * @return array{0: DocumentVerification, 1: PurchaseOrder, 2: ?Inspection, 3: Company}
     */
    private function createVerificationFixture(
        User $inspector,
        string $status,
        bool $withNonB3Document = false,
        bool $withInspection = false,
    ): array {
        $sellerCompany = Company::factory()->seller()->create();
        $buyerCompany = Company::factory()->buyer()->create();

        if ($withNonB3Document) {
            CompanyDocument::query()->create([
                'id_company' => $sellerCompany->id_company,
                'jenis' => 'SURAT_NON_B3',
                'file_url' => 'company-documents/surat-non-b3-'.Str::lower(Str::random(6)).'.pdf',
                'status' => CompanyDocument::STATUS_VALID,
                'berlaku_sampai' => now()->addYear()->toDateString(),
            ]);
        }

        $contract = RfqContract::factory()->create([
            'companies_id_company' => $buyerCompany->id_company,
        ]);

        $purchaseOrder = PurchaseOrder::factory()->create([
            'companies_id_seller' => $sellerCompany->id_company,
            'companies_id_buyer' => $buyerCompany->id_company,
            'rfq_contracts_id_rfq_contract' => $contract->id_rfq_contract,
            'status' => 'INSPEKSI',
        ]);

        $inspection = null;
        if ($withInspection) {
            $inspection = Inspection::factory()->create([
                'purchase_orders_id_purchase_order' => $purchaseOrder->id_purchase_order,
                'users_id_user' => $inspector->id_user,
                'status' => Inspection::STATUS_DITUGASKAN,
            ]);
        }

        $verification = DocumentVerification::factory()->create([
            'purchase_orders_id_purchase_order' => $purchaseOrder->id_purchase_order,
            'users_id_user' => $inspector->id_user,
            'status' => $status,
            'checklist' => null,
            'alasan' => $status === DocumentVerification::STATUS_DITOLAK
                ? 'Dokumen legalitas belum sesuai.'
                : null,
        ]);

        return [$verification, $purchaseOrder, $inspection, $sellerCompany];
    }
}
