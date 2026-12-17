<?php

namespace Tests\Browser;

use App\Enums\InspectionEvidenceSource;
use App\Enums\InspectionOutcome;
use App\Enums\InspectionResultStatus;
use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Company;
use App\Models\Inspection;
use App\Models\InspectionResult;
use App\Models\Listing;
use App\Models\PurchaseOrder;
use App\Models\RfqContract;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Pages\LoginPage;
use Tests\Browser\Pages\Pbi19Page;
use Tests\DuskTestCase;

#[Group('SYM-23')]
class Pbi19Test extends DuskTestCase
{
    public function test_dsk_pbi19_020_inspector_can_finalize_passing_quality_report(): void
    {
        [$inspector, $password] = $this->createUser('INSPECTOR', 'Inspector PBI19 Lulus');
        [$inspection, $order] = $this->createInspectionFixture($inspector);

        $detailPath = '/inspector/laporan-mutu/'.$inspection->id_inspection;

        $this->browse(function (Browser $browser) use ($inspector, $password, $inspection, $order, $detailPath): void {
            $browser->visit(new LoginPage)->signIn($inspector->email, $password);

            $browser->visit(new Pbi19Page)
                ->assertSee('PO #'.$order->id_purchase_order)
                ->openReport($inspection)
                ->fillParameterValue('kadar_air', '9.99')
                ->fillParameterValue('kadar_kemurnian', '5.01')
                ->selectEvidenceSource(InspectionEvidenceSource::FOTO->value)
                ->fillSummary('Seluruh parameter berada dalam ambang batas mutu.')
                ->finalizeReport()
                ->waitForText('berhasil difinalisasi')
                ->assertPathIs($detailPath)
                ->refresh()
                ->waitForText('Parameter pemeriksaan')
                ->assertSee('Final')
                ->assertSee('Lolos')
                ->assertSee('Lolos Inspeksi')
                ->assertMissing('button[type="submit"][name="aksi"][value="final"]');
        });

        $order->refresh();
        $inspection->refresh();
        $result = InspectionResult::query()
            ->where('inspections_id_inspection', $inspection->id_inspection)
            ->sole();

        $this->assertSame(InspectionResultStatus::FINAL, $result->status);
        $this->assertSame(InspectionOutcome::LULUS, $result->hasil);
        $this->assertSame(Inspection::STATUS_SELESAI, $inspection->status);
        $this->assertSame(OrderStatus::LOLOS_INSPEKSI, $order->status);
    }

    public function test_dsk_pbi19_024_inspector_finalizing_out_of_threshold_fails_order(): void
    {
        [$inspector, $password] = $this->createUser('INSPECTOR', 'Inspector PBI19 Gagal');
        [$inspection, $order] = $this->createInspectionFixture($inspector);

        $detailPath = '/inspector/laporan-mutu/'.$inspection->id_inspection;

        $this->browse(function (Browser $browser) use ($inspector, $password, $detailPath): void {
            $browser->visit(new LoginPage)->signIn($inspector->email, $password);

            $browser->visit($detailPath)
                ->waitForText('Parameter pemeriksaan');

            $page = new Pbi19Page;
            $page->fillParameterValue($browser, 'kadar_air', '10.01');
            $page->fillParameterValue($browser, 'kadar_kemurnian', '5.01');
            $page->selectEvidenceSource($browser, InspectionEvidenceSource::FOTO->value);
            $page->fillSummary($browser, 'Kadar air melebihi ambang maksimum.');
            $page->finalizeReport($browser);

            $browser->waitForText('berhasil difinalisasi')
                ->assertPathIs($detailPath)
                ->refresh()
                ->waitForText('Parameter pemeriksaan')
                ->assertSee('Final')
                ->assertSee('Tidak lolos')
                ->assertSee('Gagal Inspeksi')
                ->assertMissing('button[type="submit"][name="aksi"][value="final"]');
        });

        $order->refresh();
        $inspection->refresh();
        $result = InspectionResult::query()
            ->where('inspections_id_inspection', $inspection->id_inspection)
            ->sole();

        $this->assertSame(InspectionResultStatus::FINAL, $result->status);
        $this->assertSame(InspectionOutcome::GAGAL, $result->hasil);
        $this->assertSame(Inspection::STATUS_SELESAI, $inspection->status);
        $this->assertSame(OrderStatus::GAGAL_INSPEKSI, $order->status);
    }

    public function test_dsk_pbi19_009_finalizing_with_missing_required_parameter_is_blocked(): void
    {
        [$inspector, $password] = $this->createUser('INSPECTOR', 'Inspector PBI19 Kosong');
        [$inspection, $order] = $this->createInspectionFixture($inspector);

        $detailPath = '/inspector/laporan-mutu/'.$inspection->id_inspection;

        $this->browse(function (Browser $browser) use ($inspector, $password, $detailPath): void {
            $browser->visit(new LoginPage)->signIn($inspector->email, $password);

            $browser->visit($detailPath)
                ->waitForText('Parameter pemeriksaan');

            $page = new Pbi19Page;
            $page->fillParameterValue($browser, 'kadar_air', '');
            $page->fillParameterValue($browser, 'kadar_kemurnian', '6');
            $page->finalizeReport($browser);

            $browser->waitForText('Semua parameter wajib harus diisi sebelum finalisasi: Kadar Air.')
                ->assertPathIs($detailPath);
        });

        $order->refresh();

        $this->assertSame(OrderStatus::INSPEKSI, $order->status);
        $this->assertSame(
            0,
            InspectionResult::query()
                ->where('inspections_id_inspection', $inspection->id_inspection)
                ->where('status', InspectionResultStatus::FINAL->value)
                ->count()
        );
    }

    public function test_dsk_pbi19_006_inspector_can_save_and_revise_draft_without_changing_po(): void
    {
        [$inspector, $password] = $this->createUser('INSPECTOR', 'Inspector PBI19 Draf');
        [$inspection, $order] = $this->createInspectionFixture($inspector);

        $detailPath = '/inspector/laporan-mutu/'.$inspection->id_inspection;

        $this->browse(function (Browser $browser) use ($inspector, $password, $detailPath): void {
            $browser->visit(new LoginPage)->signIn($inspector->email, $password);

            $browser->visit($detailPath)
                ->waitForText('Parameter pemeriksaan');

            $page = new Pbi19Page;
            $page->fillParameterValue($browser, 'kadar_air', '9');
            $page->fillParameterValue($browser, 'kadar_kemurnian', '6');
            $page->saveDraft($browser);

            $browser->waitForText('Draf laporan verifikasi mutu berhasil disimpan.');

            $page->fillParameterValue($browser, 'kadar_air', '8');
            $page->saveDraft($browser);

            $browser->waitForText('Draf laporan verifikasi mutu berhasil disimpan.')
                ->refresh()
                ->waitForText('Parameter pemeriksaan')
                ->assertInputValue('input[name="nilai[kadar_air]"]', '8')
                ->assertSee('Draf');
        });

        $order->refresh();
        $result = InspectionResult::query()
            ->where('inspections_id_inspection', $inspection->id_inspection)
            ->sole();

        $this->assertSame(InspectionResultStatus::DRAF, $result->status);
        $this->assertSame(OrderStatus::INSPEKSI, $order->status);
    }

    public function test_dsk_pbi19_033_other_inspector_cannot_access_draft_report(): void
    {
        [$ownerInspector] = $this->createUser('INSPECTOR', 'Inspector Pemilik Draf');
        [$otherInspector, $otherPassword] = $this->createUser('INSPECTOR', 'Inspector Lain');
        [$inspection] = $this->createInspectionFixture($ownerInspector);

        $detailPath = '/inspector/laporan-mutu/'.$inspection->id_inspection;

        $this->browse(function (Browser $browser) use ($otherInspector, $otherPassword, $detailPath): void {
            $browser->visit(new LoginPage)->signIn($otherInspector->email, $otherPassword);

            $browser->visit($detailPath)
                ->assertSee('403')
                ->assertDontSee('Parameter pemeriksaan');
        });
    }

    public function test_dsk_pbi19_037_unrelated_buyer_cannot_view_final_report(): void
    {
        [$inspector] = $this->createUser('INSPECTOR', 'Inspector Laporan Final');
        [$inspection] = $this->createInspectionFixture($inspector);

        InspectionResult::query()->create([
            'inspections_id_inspection' => $inspection->id_inspection,
            'parameter_uji' => ['items' => []],
            'sumber_bukti' => InspectionEvidenceSource::FOTO,
            'hasil' => InspectionOutcome::LULUS,
            'lampiran_url' => null,
            'status' => InspectionResultStatus::FINAL,
        ]);

        $otherBuyerCompany = Company::factory()->buyer()->create();
        [$otherBuyer, $otherBuyerPassword] = $this->createUser('BUYER', 'Buyer Luar PO', $otherBuyerCompany->id_company);

        $detailPath = '/inspector/laporan-mutu/'.$inspection->id_inspection;

        $this->browse(function (Browser $browser) use ($otherBuyer, $otherBuyerPassword, $detailPath): void {
            $browser->visit(new LoginPage)->signIn($otherBuyer->email, $otherBuyerPassword);

            $browser->visit($detailPath)
                ->assertSee('403')
                ->assertDontSee('Parameter pemeriksaan');
        });
    }

    /**
     * @return array{0: User, 1: string}
     */
    private function createUser(string $role, string $label, ?int $companyId = null): array
    {
        $password = Str::random(24);
        $user = User::query()->create([
            'nama' => $label.' '.Str::upper(Str::random(5)),
            'email' => Str::lower(Str::random(12)).'@example.test',
            'role' => $role,
            'id_company' => $companyId,
            'password_hash' => Hash::make($password),
            'status' => 'AKTIF',
        ]);

        return [$user, $password];
    }

    /**
     * @return array{0: Inspection, 1: PurchaseOrder}
     */
    private function createInspectionFixture(User $inspector): array
    {
        $sellerCompany = Company::factory()->seller()->create();
        $buyerCompany = Company::factory()->buyer()->create();

        $category = Category::factory()->create([
            'kadar_air_maks_persen' => 10.00,
            'toleransi_kadar_air_poin' => 0.00,
            'spec_schema' => [
                [
                    'nama' => 'Kadar Air',
                    'tipe' => 'number',
                    'satuan' => '%',
                    'wajib' => true,
                    'min' => 0,
                    'maks' => 10,
                ],
                [
                    'nama' => 'Kadar Kemurnian',
                    'tipe' => 'number',
                    'satuan' => '%',
                    'wajib' => true,
                    'min' => 5,
                ],
            ],
        ]);

        $listing = Listing::factory()->create([
            'companies_id_company' => $sellerCompany->id_company,
            'categories_id_categories' => $category->id_categories,
        ]);

        $contract = RfqContract::factory()->create([
            'companies_id_company' => $buyerCompany->id_company,
            'listings_id_listings' => $listing->id_listings,
        ]);

        $order = PurchaseOrder::factory()->create([
            'companies_id_seller' => $sellerCompany->id_company,
            'companies_id_buyer' => $buyerCompany->id_company,
            'rfq_contracts_id_rfq_contract' => $contract->id_rfq_contract,
            'kadar_air_maks_persen' => 10.00,
            'toleransi_kadar_air_poin' => 0.00,
            'status' => OrderStatus::INSPEKSI,
        ]);

        $inspection = Inspection::factory()->create([
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'users_id_user' => $inspector->id_user,
            'mode_verifikasi' => Inspection::MODE_DESK,
            'status' => Inspection::STATUS_DITUGASKAN,
        ]);

        return [$inspection, $order];
    }
}
