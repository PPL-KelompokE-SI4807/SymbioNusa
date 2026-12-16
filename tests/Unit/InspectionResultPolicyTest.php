<?php

namespace Tests\Unit;

use App\Enums\InspectionOutcome;
use App\Enums\InspectionResultStatus;
use App\Enums\OrderStatus;
use App\Models\Inspection;
use App\Models\InspectionResult;
use App\Models\PurchaseOrder;
use App\Models\User;
use App\Policies\InspectionResultPolicy;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-23')]
class InspectionResultPolicyTest extends TestCase
{
    private InspectionResultPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();

        $this->policy = new InspectionResultPolicy;
    }

    public function test_view_any_hanya_mengizinkan_inspector_dan_admin(): void
    {
        $this->assertTrue($this->policy->viewAny($this->makeUser(1, 'ADMIN')));
        $this->assertTrue($this->policy->viewAny($this->makeUser(2, 'INSPECTOR')));
        $this->assertFalse($this->policy->viewAny($this->makeUser(3, 'SELLER', 10)));
        $this->assertFalse($this->policy->viewAny($this->makeUser(4, 'BUYER', 20)));
    }

    public function test_save_dan_update_memeriksa_peran_status_aktif_penugasan_status_po_dan_finalisasi(): void
    {
        $assignedInspector = $this->makeUser(10, 'INSPECTOR', null, 'AKTIF');
        $inactiveInspector = $this->makeUser(10, 'INSPECTOR', null, 'NONAKTIF');
        $otherInspector = $this->makeUser(11, 'INSPECTOR', null, 'AKTIF');
        $admin = $this->makeUser(1, 'ADMIN', null, 'AKTIF');

        $poInspeksi = $this->makePo(100, 200, OrderStatus::INSPEKSI);
        $inspection = $this->makeInspection(10, Inspection::STATUS_DITUGASKAN, $poInspeksi);

        // Inspector aktif yang ditugaskan boleh menyimpan saat PO INSPEKSI & belum FINAL
        $this->assertTrue($this->policy->save($assignedInspector, $inspection));

        // Inspector NONAKTIF, Inspector lain, dan Admin tidak boleh menyimpan
        $this->assertFalse($this->policy->save($inactiveInspector, $inspection));
        $this->assertFalse($this->policy->save($otherInspector, $inspection));
        $this->assertFalse($this->policy->save($admin, $inspection));

        // Penugasan DIBATALKAN tidak boleh disimpan
        $cancelledInspection = $this->makeInspection(10, Inspection::STATUS_DIBATALKAN, $poInspeksi);
        $this->assertFalse($this->policy->save($assignedInspector, $cancelledInspection));

        // PO berstatus DIKONFIRMASI masih diizinkan, sedangkan DIBATALKAN atau SELESAI ditolak
        $poConfirmed = $this->makePo(100, 200, OrderStatus::DIKONFIRMASI);
        $this->assertTrue($this->policy->save($assignedInspector, $this->makeInspection(10, Inspection::STATUS_DITUGASKAN, $poConfirmed)));

        $poCancelled = $this->makePo(100, 200, OrderStatus::DIBATALKAN);
        $this->assertFalse($this->policy->save($assignedInspector, $this->makeInspection(10, Inspection::STATUS_DITUGASKAN, $poCancelled)));

        // Laporan DRAF boleh di-update; laporan FINAL tidak boleh disimpan atau di-update
        $draftResult = $this->makeResult($inspection, InspectionResultStatus::DRAF);
        $inspection->setRelation('result', $draftResult);
        $this->assertTrue($this->policy->update($assignedInspector, $draftResult));

        $finalResult = $this->makeResult($inspection, InspectionResultStatus::FINAL, InspectionOutcome::LULUS);
        $inspection->setRelation('result', $finalResult);
        $this->assertFalse($this->policy->save($assignedInspector, $inspection));
        $this->assertFalse($this->policy->update($assignedInspector, $finalResult));
    }

    public function test_view_view_for_inspection_dan_download_attachment_sesuai_peran_dan_status_laporan(): void
    {
        $admin = $this->makeUser(1, 'ADMIN');
        $assignedInspector = $this->makeUser(10, 'INSPECTOR');
        $otherInspector = $this->makeUser(11, 'INSPECTOR');
        $seller = $this->makeUser(20, 'SELLER', 100);
        $buyer = $this->makeUser(21, 'BUYER', 200);
        $outsider = $this->makeUser(22, 'BUYER', 300);

        $po = $this->makePo(100, 200, OrderStatus::INSPEKSI);
        $inspection = $this->makeInspection(10, Inspection::STATUS_DIPROSES, $po);
        $draftResult = $this->makeResult($inspection, InspectionResultStatus::DRAF, null, null);
        $inspection->setRelation('result', $draftResult);

        // Saat DRAF: hanya Admin & Inspector yang ditugaskan boleh melihat; lampiran null tidak bisa diunduh
        $this->assertTrue($this->policy->view($admin, $draftResult));
        $this->assertTrue($this->policy->view($assignedInspector, $draftResult));
        $this->assertFalse($this->policy->view($otherInspector, $draftResult));
        $this->assertFalse($this->policy->view($seller, $draftResult));
        $this->assertFalse($this->policy->view($buyer, $draftResult));
        $this->assertFalse($this->policy->viewForInspection($seller, $inspection));
        $this->assertFalse($this->policy->downloadAttachment($assignedInspector, $draftResult));

        // Saat FINAL dengan lampiran: Seller & Buyer perusahaan terkait boleh melihat & mengunduh, pihak luar ditolak
        $finalResult = $this->makeResult($inspection, InspectionResultStatus::FINAL, InspectionOutcome::LULUS, 'inspections/1/laporan.pdf');
        $inspection->setRelation('result', $finalResult);

        $this->assertTrue($this->policy->view($seller, $finalResult));
        $this->assertTrue($this->policy->view($buyer, $finalResult));
        $this->assertTrue($this->policy->viewForInspection($seller, $inspection));
        $this->assertTrue($this->policy->viewForInspection($buyer, $inspection));
        $this->assertTrue($this->policy->downloadAttachment($seller, $finalResult));
        $this->assertTrue($this->policy->downloadAttachment($buyer, $finalResult));

        $this->assertFalse($this->policy->view($outsider, $finalResult));
        $this->assertFalse($this->policy->viewForInspection($outsider, $inspection));
        $this->assertFalse($this->policy->downloadAttachment($outsider, $finalResult));
    }

    private function makeUser(int $id, string $role, ?int $companyId = null, string $status = 'AKTIF'): User
    {
        $user = new User([
            'id_user' => $id,
            'role' => $role,
            'id_company' => $companyId,
            'status' => $status,
        ]);

        return $user;
    }

    private function makePo(int $sellerId, int $buyerId, OrderStatus $status): PurchaseOrder
    {
        return new PurchaseOrder([
            'companies_id_seller' => $sellerId,
            'companies_id_buyer' => $buyerId,
            'status' => $status,
        ]);
    }

    private function makeInspection(int $inspectorId, string $status, PurchaseOrder $po): Inspection
    {
        $inspection = new Inspection([
            'users_id_user' => $inspectorId,
            'status' => $status,
        ]);
        $inspection->setRelation('purchaseOrder', $po);
        $inspection->setRelation('result', null);

        return $inspection;
    }

    private function makeResult(
        Inspection $inspection,
        InspectionResultStatus $status,
        ?InspectionOutcome $hasil = null,
        ?string $lampiranUrl = null
    ): InspectionResult {
        $result = new InspectionResult([
            'status' => $status,
            'hasil' => $hasil,
            'lampiran_url' => $lampiranUrl,
        ]);
        $result->setRelation('inspection', $inspection);

        return $result;
    }
}
