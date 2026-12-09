<?php

namespace Tests\Feature;

use App\Enums\SupplyFrequency;
use App\Enums\SupplyScheduleStatus;
use App\Models\Company;
use App\Models\Listing;
use App\Models\PurchaseOrder;
use App\Models\RfqContract;
use App\Models\SupplySchedule;
use App\Models\User;
use App\Services\SupplySchedule\SupplyScheduleService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-14')]
class SupplyScheduleTest extends TestCase
{
    use DatabaseTransactions;

    public function test_seller_terverifikasi_dapat_melihat_halaman_jadwal_kalender_dan_proyeksi_kaca(): void
    {
        $seller = User::factory()->seller()->create();
        $listing = Listing::factory()->create([
            'companies_id_company' => $seller->id_company,
            'judul' => 'Cacahan Plastik PP Bersih',
            'volume_kg' => 3000.00,
        ]);

        SupplySchedule::factory()->weekly()->create([
            'listings_id_listings' => $listing->id_listings,
            'volume_per_periode_kg' => 500.00,
            'mulai' => now()->addDays(2)->toDateString(),
            'selesai' => now()->addMonths(3)->toDateString(),
            'status' => SupplyScheduleStatus::AKTIF,
        ]);

        $response = $this->actingAs($seller)->get(route('seller.schedules.index'));

        $response->assertOk();
        $response->assertSee('dash-kaca');
        $response->assertSee('kaca-backdrop', false);
        $response->assertSee('Jadwal Pasokan Berkala');
        $response->assertSee('Kalender Pasokan');
        $response->assertSee('Proyeksi volume 3 bulan');
        $response->assertSee('Cacahan Plastik PP Bersih');
        $response->assertSee('Mingguan');
    }

    public function test_seller_dapat_membuat_jadwal_pasokan_mingguan_dan_bulanan(): void
    {
        $seller = User::factory()->seller()->create();
        $listing = Listing::factory()->create([
            'companies_id_company' => $seller->id_company,
            'volume_kg' => 2000.00,
        ]);

        $mulai = now()->addDays(3)->toDateString();
        $selesai = now()->addMonths(2)->toDateString();

        $response = $this->actingAs($seller)->post(route('seller.schedules.store'), [
            'listings_id_listings' => $listing->id_listings,
            'frekuensi' => SupplyFrequency::MINGGUAN->value,
            'volume_per_periode_kg' => 400.00,
            'mulai' => $mulai,
            'selesai' => $selesai,
        ]);

        $response->assertRedirect(route('seller.schedules.index'));
        $this->assertDatabaseHas('supply_schedules', [
            'listings_id_listings' => $listing->id_listings,
            'frekuensi' => 'MINGGUAN',
            'volume_per_periode_kg' => '400.00',
            'status' => 'AKTIF',
        ]);
    }

    public function test_jadwal_ditolak_bila_volume_melebihi_kapasitas_listing_atau_total_jadwal_aktif_tumpang_tindih(): void
    {
        $seller = User::factory()->seller()->create();
        $listing = Listing::factory()->create([
            'companies_id_company' => $seller->id_company,
            'volume_kg' => 1000.00,
        ]);

        // Kasus 1: tunggal melebihi kapasitas
        $response = $this->actingAs($seller)->post(route('seller.schedules.store'), [
            'listings_id_listings' => $listing->id_listings,
            'frekuensi' => SupplyFrequency::BULANAN->value,
            'volume_per_periode_kg' => 1200.00,
            'mulai' => now()->addDays(2)->toDateString(),
        ]);

        $response->assertSessionHasErrors('volume_per_periode_kg');

        // Buat jadwal aktif pertama 700 kg
        SupplySchedule::factory()->create([
            'listings_id_listings' => $listing->id_listings,
            'volume_per_periode_kg' => 700.00,
            'mulai' => now()->addDays(1)->toDateString(),
            'selesai' => now()->addMonths(2)->toDateString(),
            'status' => SupplyScheduleStatus::AKTIF,
        ]);

        // Kasus 2: jadwal kedua pada periode tumpang tindih 400 kg (700 + 400 > 1000)
        $overlapResponse = $this->actingAs($seller)->post(route('seller.schedules.store'), [
            'listings_id_listings' => $listing->id_listings,
            'frekuensi' => SupplyFrequency::MINGGUAN->value,
            'volume_per_periode_kg' => 400.00,
            'mulai' => now()->addDays(5)->toDateString(),
            'selesai' => now()->addMonth()->toDateString(),
        ]);

        $overlapResponse->assertSessionHasErrors('volume_per_periode_kg');
    }

    public function test_jadwal_ditolak_bila_listing_diarsipkan_atau_tanggal_selesai_sebelum_mulai(): void
    {
        $seller = User::factory()->seller()->create();
        $archived = Listing::factory()->archived()->create([
            'companies_id_company' => $seller->id_company,
            'volume_kg' => 1000.00,
        ]);

        $archivedResp = $this->actingAs($seller)->post(route('seller.schedules.store'), [
            'listings_id_listings' => $archived->id_listings,
            'frekuensi' => SupplyFrequency::MINGGUAN->value,
            'volume_per_periode_kg' => 200.00,
            'mulai' => now()->addDays(2)->toDateString(),
        ]);
        $archivedResp->assertSessionHasErrors('listings_id_listings');

        $activeListing = Listing::factory()->create([
            'companies_id_company' => $seller->id_company,
            'volume_kg' => 1000.00,
        ]);
        $badDateResp = $this->actingAs($seller)->post(route('seller.schedules.store'), [
            'listings_id_listings' => $activeListing->id_listings,
            'frekuensi' => SupplyFrequency::BULANAN->value,
            'volume_per_periode_kg' => 200.00,
            'mulai' => now()->addDays(10)->toDateString(),
            'selesai' => now()->addDays(5)->toDateString(),
        ]);
        $badDateResp->assertSessionHasErrors('selesai');
    }

    public function test_seller_dapat_mengubah_jadwal_tanpa_memengaruhi_po_yang_sudah_ada(): void
    {
        $seller = User::factory()->seller()->create();
        $buyerCompany = Company::factory()->buyer()->create();
        $listing = Listing::factory()->create([
            'companies_id_company' => $seller->id_company,
            'volume_kg' => 3000.00,
        ]);

        $rfq = RfqContract::factory()->disepakati(800.0, 3200.0)->create([
            'listings_id_listings' => $listing->id_listings,
            'companies_id_company' => $buyerCompany->id_company,
        ]);

        $po = PurchaseOrder::factory()->dikonfirmasi()->create([
            'rfq_contracts_id_rfq_contract' => $rfq->id_rfq_contract,
            'companies_id_seller' => $seller->id_company,
            'companies_id_buyer' => $buyerCompany->id_company,
            'volume_kg' => 800.00,
            'harga_per_kg' => 3200.00,
        ]);

        $schedule = SupplySchedule::factory()->weekly()->create([
            'listings_id_listings' => $listing->id_listings,
            'volume_per_periode_kg' => 500.00,
            'mulai' => now()->addDays(2)->toDateString(),
        ]);

        $response = $this->actingAs($seller)->put(route('seller.schedules.update', $schedule), [
            'frekuensi' => SupplyFrequency::BULANAN->value,
            'volume_per_periode_kg' => 1200.00,
            'mulai' => now()->addDays(4)->toDateString(),
            'selesai' => now()->addMonths(4)->toDateString(),
        ]);

        $response->assertRedirect(route('seller.schedules.index'));

        $this->assertDatabaseHas('supply_schedules', [
            'id_supply_schedule' => $schedule->id_supply_schedule,
            'frekuensi' => 'BULANAN',
            'volume_per_periode_kg' => '1200.00',
        ]);

        // Data PO yang sudah ada tidak berubah oleh perubahan jadwal pasokan.
        $this->assertDatabaseHas('purchase_orders', [
            'id_purchase_order' => $po->id_purchase_order,
            'volume_kg' => '800.00',
            'harga_per_kg' => '3200.00',
        ]);
    }

    public function test_seller_dapat_menghentikan_jadwal_dan_jadwal_dihentikan_tidak_bisa_diubah(): void
    {
        $seller = User::factory()->seller()->create();
        $listing = Listing::factory()->create([
            'companies_id_company' => $seller->id_company,
            'volume_kg' => 2000.00,
        ]);
        $schedule = SupplySchedule::factory()->create([
            'listings_id_listings' => $listing->id_listings,
            'status' => SupplyScheduleStatus::AKTIF,
        ]);

        $stopResponse = $this->actingAs($seller)->post(route('seller.schedules.stop', $schedule));
        $stopResponse->assertRedirect(route('seller.schedules.index'));

        $this->assertDatabaseHas('supply_schedules', [
            'id_supply_schedule' => $schedule->id_supply_schedule,
            'status' => 'DIHENTIKAN',
        ]);

        $this->actingAs($seller)
            ->get(route('seller.schedules.edit', $schedule))
            ->assertForbidden();

        $this->actingAs($seller)
            ->put(route('seller.schedules.update', $schedule), [
                'frekuensi' => SupplyFrequency::MINGGUAN->value,
                'volume_per_periode_kg' => 300.00,
                'mulai' => now()->addDays(2)->toDateString(),
            ])
            ->assertSessionHasErrors('frekuensi');
    }

    public function test_peran_tidak_berhak_perusahaan_belum_terverifikasi_dan_seller_lain_ditolak(): void
    {
        $buyer = User::factory()->buyer()->create();
        $unverifiedSellerCompany = Company::factory()->seller()->pending()->create();
        $unverifiedSeller = User::factory()->seller($unverifiedSellerCompany)->create();

        $ownerSeller = User::factory()->seller()->create();
        $otherSeller = User::factory()->seller()->create();
        $ownerListing = Listing::factory()->create([
            'companies_id_company' => $ownerSeller->id_company,
            'volume_kg' => 2000.00,
        ]);
        $otherListing = Listing::factory()->create([
            'companies_id_company' => $otherSeller->id_company,
            'volume_kg' => 2000.00,
        ]);
        $ownerSchedule = SupplySchedule::factory()->create([
            'listings_id_listings' => $ownerListing->id_listings,
        ]);

        // Buyer & perusahaan belum terverifikasi ditolak.
        $this->actingAs($buyer)->get(route('seller.schedules.index'))->assertForbidden();
        $this->actingAs($unverifiedSeller)->get(route('seller.schedules.index'))->assertForbidden();
        $this->actingAs($buyer)->post(route('seller.schedules.store'), [
            'listings_id_listings' => $ownerListing->id_listings,
            'frekuensi' => SupplyFrequency::MINGGUAN->value,
            'volume_per_periode_kg' => 100,
            'mulai' => now()->addDay()->toDateString(),
        ])->assertForbidden();

        // Seller perusahaan lain tidak bisa membuat pada listing orang lain, mengubah, atau menghentikan jadwal orang lain.
        $this->actingAs($otherSeller)->post(route('seller.schedules.store'), [
            'listings_id_listings' => $ownerListing->id_listings,
            'frekuensi' => SupplyFrequency::MINGGUAN->value,
            'volume_per_periode_kg' => 100,
            'mulai' => now()->addDay()->toDateString(),
        ])->assertForbidden();

        $this->actingAs($otherSeller)->get(route('seller.schedules.edit', $ownerSchedule))->assertForbidden();
        $this->actingAs($otherSeller)->put(route('seller.schedules.update', $ownerSchedule), [
            'frekuensi' => SupplyFrequency::BULANAN->value,
            'volume_per_periode_kg' => 100,
            'mulai' => now()->addDay()->toDateString(),
        ])->assertForbidden();
        $this->actingAs($otherSeller)->post(route('seller.schedules.stop', $ownerSchedule))->assertForbidden();

        // Daftar Seller tidak menampilkan jadwal milik perusahaan lain.
        $this->actingAs($otherSeller)
            ->get(route('seller.schedules.index'))
            ->assertOk()
            ->assertDontSee($ownerListing->judul);

        $this->assertNotNull($otherListing->id_listings);
    }

    public function test_buyer_dapat_melihat_jadwal_pasokan_aktif_di_halaman_katalog_detail(): void
    {
        $seller = User::factory()->seller()->create();
        $buyer = User::factory()->buyer()->create();

        $listing = Listing::factory()->create([
            'companies_id_company' => $seller->id_company,
            'judul' => 'Serbuk Kayu Jati Kering',
            'status' => 'PUBLISHED',
            'volume_kg' => 4000.00,
            'stok_kg' => 4000.00,
        ]);

        SupplySchedule::factory()->weekly()->create([
            'listings_id_listings' => $listing->id_listings,
            'volume_per_periode_kg' => 600.00,
            'mulai' => now()->addDays(2)->toDateString(),
            'status' => SupplyScheduleStatus::AKTIF,
        ]);

        SupplySchedule::factory()->monthly()->stopped()->create([
            'listings_id_listings' => $listing->id_listings,
            'volume_per_periode_kg' => 999.00,
            'mulai' => now()->addDays(5)->toDateString(),
        ]);

        $response = $this->actingAs($buyer)->get(route('catalog.show', $listing));

        $response->assertOk();
        $response->assertSee('Jadwal Pasokan Berkala');
        $response->assertSee('Mingguan');
        $response->assertSee('600');
        // Jadwal yang sudah dihentikan tidak tampil ke Buyer.
        $response->assertDontSee('999');
    }

    public function test_service_menghitung_kejadian_kalender_dan_proyeksi_tiga_bulan_dengan_akurat(): void
    {
        $service = app(SupplyScheduleService::class);
        $seller = User::factory()->seller()->create();
        $listing = Listing::factory()->create([
            'companies_id_company' => $seller->id_company,
            'volume_kg' => 2000.00,
        ]);

        $ref = Carbon::create(2026, 12, 1)->startOfDay();
        SupplySchedule::factory()->weekly()->create([
            'listings_id_listings' => $listing->id_listings,
            'volume_per_periode_kg' => 250.00,
            'mulai' => '2026-12-01',
            'selesai' => '2026-12-22',
            'status' => SupplyScheduleStatus::AKTIF,
        ]);

        $dashboard = $service->getSellerDashboardData((int) $seller->id_company, ['bulan' => '2026-12'], $ref);

        // 1, 8, 15, 22 Des = 4 kejadian * 250 kg = 1.000 kg
        $this->assertSame(1000.0, $dashboard['projection'][0]['total_kg']);
        $this->assertSame(4, $dashboard['projection'][0]['occurrences']);
        $this->assertSame(0.0, $dashboard['projection'][1]['total_kg']);
        $this->assertSame(1000.0, $dashboard['summary']['total_three_month_kg']);
    }
}
