<?php

namespace Tests\Browser;

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Company;
use App\Models\DocumentVerification;
use App\Models\Inspection;
use App\Models\InspectorProfile;
use App\Models\Listing;
use App\Models\PurchaseOrder;
use App\Models\RfqContract;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Pages\LoginPage;
use Tests\Browser\Pages\Pbi18Page;
use Tests\DuskTestCase;

#[Group('SYM-22')]
class Pbi18Test extends DuskTestCase
{
    public function test_dsk_pbi18_027_admin_can_assign_desk_inspection_and_inspector_sees_task(): void
    {
        [$admin, $adminPassword] = $this->createUser('ADMIN', 'Admin PBI18');
        [$inspector, $inspectorPassword] = $this->createEligibleInspector('Inspector PBI18', 'Jawa Barat');
        [$order, $category] = $this->createConfirmedOrder(volumeKg: 500, riskLevel: 'RENDAH');

        $inspector->inspectorProfile()->update([
            'bidang_keahlian' => [$category->id_categories],
        ]);

        $schedule = now()->addDays(2)->setHour(9)->setMinute(0)->format('Y-m-d\TH:i');

        $this->browse(function (Browser $browser) use ($admin, $adminPassword, $inspector, $inspectorPassword, $order, $schedule): void {
            $browser->visit(new LoginPage)->signIn($admin->email, $adminPassword);

            $browser->visit(new Pbi18Page)
                ->assertSee('PO #'.$order->id_purchase_order)
                ->openAssignForm($order)
                ->assertSee('Mode DESK')
                ->assertSee($inspector->nama)
                ->selectInspector($inspector->id_user)
                ->setSchedule($schedule)
                ->submitAssignment()
                ->waitForLocation('/admin/penugasan-inspeksi')
                ->assertSee("Inspector berhasil ditugaskan untuk PO #{$order->id_purchase_order}.")
                ->refresh()
                ->waitForText('Riwayat Penugasan Inspeksi')
                ->assertSee('PO #'.$order->id_purchase_order)
                ->assertSee($inspector->nama);

            $browser->driver->manage()->deleteAllCookies();

            $browser->visit(new LoginPage)->signIn($inspector->email, $inspectorPassword);

            $browser->visit('/inspector/tugas-inspeksi')
                ->waitForText('PO #'.$order->id_purchase_order)
                ->assertSee('PO #'.$order->id_purchase_order);
        });

        $order->refresh();
        $inspection = Inspection::query()
            ->where('purchase_orders_id_purchase_order', $order->id_purchase_order)
            ->sole();
        $verification = DocumentVerification::query()
            ->where('purchase_orders_id_purchase_order', $order->id_purchase_order)
            ->where('users_id_user', $inspector->id_user)
            ->sole();

        $this->assertSame(OrderStatus::INSPEKSI, $order->status);
        $this->assertSame(Inspection::STATUS_DITUGASKAN, $inspection->status);
        $this->assertSame(Inspection::MODE_DESK, $inspection->mode_verifikasi);
        $this->assertSame($inspector->id_user, $inspection->users_id_user);
        $this->assertSame(DocumentVerification::STATUS_MENUNGGU, $verification->status);
    }

    public function test_dsk_pbi18_029_override_without_reason_is_rejected(): void
    {
        [$admin, $adminPassword] = $this->createUser('ADMIN', 'Admin PBI18 Override');
        [$inspector] = $this->createEligibleInspector('Inspector Override', 'Jawa Barat');
        [$order, $category] = $this->createConfirmedOrder(volumeKg: 500, riskLevel: 'RENDAH');

        $inspector->inspectorProfile()->update([
            'bidang_keahlian' => [$category->id_categories],
        ]);

        $assignPath = '/admin/penugasan-inspeksi/'.$order->id_purchase_order.'/tugaskan';
        $schedule = now()->addDays(2)->setHour(10)->setMinute(0)->format('Y-m-d\TH:i');

        $this->browse(function (Browser $browser) use ($admin, $adminPassword, $inspector, $assignPath, $schedule): void {
            $browser->visit(new LoginPage)->signIn($admin->email, $adminPassword);

            $browser->visit($assignPath)
                ->waitForText('Form Penugasan Inspeksi')
                ->assertSee('Mode DESK');

            $page = new Pbi18Page;
            $page->selectMode($browser, Inspection::MODE_LAPANGAN);
            $page->selectInspector($browser, $inspector->id_user);
            $page->setSchedule($browser, $schedule);

            $browser->waitFor('#alasan_mode')
                ->clear('#alasan_mode')
                ->click('form[action$="/tugaskan"] button[type="submit"]')
                ->waitForText('Alasan wajib diisi jika mode verifikasi diubah dari rekomendasi sistem.')
                ->assertPathIs($assignPath);
        });

        $order->refresh();

        $this->assertSame(OrderStatus::DIKONFIRMASI, $order->status);
        $this->assertSame(
            0,
            Inspection::query()->where('purchase_orders_id_purchase_order', $order->id_purchase_order)->count()
        );
    }

    public function test_dsk_pbi18_041_same_day_schedule_conflict_is_rejected(): void
    {
        [$admin, $adminPassword] = $this->createUser('ADMIN', 'Admin PBI18 Konflik');
        [$inspector] = $this->createEligibleInspector('Inspector Bentrok', 'Jawa Barat');
        [$order, $category] = $this->createConfirmedOrder(volumeKg: 500, riskLevel: 'RENDAH');
        [$otherOrder] = $this->createConfirmedOrder(volumeKg: 400, riskLevel: 'RENDAH');

        $inspector->inspectorProfile()->update([
            'bidang_keahlian' => [$category->id_categories],
        ]);

        $conflictDay = now()->addDays(3)->setHour(9)->setMinute(0)->setSecond(0);

        Inspection::factory()->create([
            'purchase_orders_id_purchase_order' => $otherOrder->id_purchase_order,
            'users_id_user' => $inspector->id_user,
            'jadwal' => $conflictDay,
            'status' => Inspection::STATUS_DITUGASKAN,
        ]);

        $assignPath = '/admin/penugasan-inspeksi/'.$order->id_purchase_order.'/tugaskan';
        $sameDayAfternoon = $conflictDay->copy()->setHour(16)->setMinute(0)->format('Y-m-d\TH:i');

        $this->browse(function (Browser $browser) use ($admin, $adminPassword, $inspector, $assignPath, $sameDayAfternoon): void {
            $browser->visit(new LoginPage)->signIn($admin->email, $adminPassword);

            $browser->visit($assignPath)
                ->waitForText('Form Penugasan Inspeksi');

            $page = new Pbi18Page;
            $page->selectInspector($browser, $inspector->id_user);
            $page->setSchedule($browser, $sameDayAfternoon);
            $page->submitAssignment($browser);

            $browser->waitForText('Inspector yang dipilih telah memiliki jadwal inspeksi lain pada tanggal yang sama.')
                ->assertPathIs($assignPath);
        });

        $order->refresh();

        $this->assertSame(OrderStatus::DIKONFIRMASI, $order->status);
        $this->assertSame(
            0,
            Inspection::query()->where('purchase_orders_id_purchase_order', $order->id_purchase_order)->count()
        );
    }

    public function test_dsk_pbi18_009_high_volume_recommends_lapangan_mode(): void
    {
        [$admin, $adminPassword] = $this->createUser('ADMIN', 'Admin PBI18 Volume');
        [$order] = $this->createConfirmedOrder(volumeKg: 10000.01, riskLevel: 'RENDAH');

        $assignPath = '/admin/penugasan-inspeksi/'.$order->id_purchase_order.'/tugaskan';

        $this->browse(function (Browser $browser) use ($admin, $adminPassword, $assignPath): void {
            $browser->visit(new LoginPage)->signIn($admin->email, $adminPassword);

            $browser->visit($assignPath)
                ->waitForText('Form Penugasan Inspeksi')
                ->assertSee('Mode LAPANGAN');
        });
    }

    public function test_dsk_pbi18_054_buyer_is_forbidden_from_assignment_form(): void
    {
        $buyerCompany = Company::factory()->buyer()->create();
        [$buyer, $buyerPassword] = $this->createUser('BUYER', 'Buyer PBI18', $buyerCompany->id_company);
        [$order] = $this->createConfirmedOrder(volumeKg: 500, riskLevel: 'RENDAH');

        $assignPath = '/admin/penugasan-inspeksi/'.$order->id_purchase_order.'/tugaskan';

        $this->browse(function (Browser $browser) use ($buyer, $buyerPassword, $assignPath): void {
            $browser->visit(new LoginPage)->signIn($buyer->email, $buyerPassword);

            $browser->visit($assignPath)
                ->assertSee('403')
                ->assertDontSee('Form Penugasan Inspeksi');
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
     * @return array{0: User, 1: string}
     */
    private function createEligibleInspector(string $label, string $region): array
    {
        [$inspector, $password] = $this->createUser('INSPECTOR', $label);

        InspectorProfile::factory()->create([
            'id_user' => $inspector->id_user,
            'wilayah_tugas' => $region,
            'status_aktif' => 1,
            'berlaku_sampai' => now()->addYear()->toDateString(),
        ]);

        return [$inspector, $password];
    }

    /**
     * @return array{0: PurchaseOrder, 1: Category}
     */
    private function createConfirmedOrder(float $volumeKg, string $riskLevel): array
    {
        $sellerCompany = Company::factory()->seller()->create([
            'alamat' => 'Bandung, Jawa Barat',
        ]);
        $buyerCompany = Company::factory()->buyer()->create();

        $category = Category::factory()->create([
            'tingkat_risiko' => $riskLevel,
            'wajib_sertifikat_lab' => 0,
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
            'volume_kg' => $volumeKg,
            'status' => OrderStatus::DIKONFIRMASI,
        ]);

        return [$order, $category];
    }
}
