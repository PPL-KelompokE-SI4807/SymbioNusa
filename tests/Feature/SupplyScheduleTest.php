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
use Illuminate\Validation\ValidationException;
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
            ->assertForbidden();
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

    public function test_service_menjaga_kapasitas_di_dalam_transaksi_create_dan_update(): void
    {
        $service = app(SupplyScheduleService::class);
        $seller = User::factory()->seller()->create();
        $listing = Listing::factory()->create([
            'companies_id_company' => $seller->id_company,
            'volume_kg' => 5000.00,
        ]);

        $first = $service->createSchedule([
            'listings_id_listings' => $listing->id_listings,
            'frekuensi' => SupplyFrequency::MINGGUAN->value,
            'volume_per_periode_kg' => 3000.00,
            'mulai' => '2026-12-10',
            'selesai' => null,
        ]);

        $second = $service->createSchedule([
            'listings_id_listings' => $listing->id_listings,
            'frekuensi' => SupplyFrequency::BULANAN->value,
            'volume_per_periode_kg' => 1500.00,
            'mulai' => '2026-12-12',
            'selesai' => null,
        ]);

        // Create tumpang tindih melebihi sisa kuota harus ditolak oleh service di dalam transaksi.
        $createRejected = false;
        try {
            $service->createSchedule([
                'listings_id_listings' => $listing->id_listings,
                'frekuensi' => SupplyFrequency::MINGGUAN->value,
                'volume_per_periode_kg' => 1000.00,
                'mulai' => '2026-12-15',
                'selesai' => null,
            ]);
        } catch (ValidationException $e) {
            $createRejected = array_key_exists('volume_per_periode_kg', $e->errors());
        }
        $this->assertTrue($createRejected);

        // Update yang masih muat (3000 + 2000 = 5000, mengecualikan $second sendiri) harus berhasil.
        $updated = $service->updateSchedule($second, [
            'frekuensi' => SupplyFrequency::BULANAN->value,
            'volume_per_periode_kg' => 2000.00,
            'mulai' => '2026-12-12',
            'selesai' => null,
        ]);
        $this->assertSame('2000.00', (string) $updated->volume_per_periode_kg);

        // Update melampaui kapasitas (3000 + 2500 > 5000) harus ditolak.
        $updateRejected = false;
        try {
            $service->updateSchedule($second, [
                'frekuensi' => SupplyFrequency::BULANAN->value,
                'volume_per_periode_kg' => 2500.00,
                'mulai' => '2026-12-12',
                'selesai' => null,
            ]);
        } catch (ValidationException $e) {
            $updateRejected = array_key_exists('volume_per_periode_kg', $e->errors());
        }
        $this->assertTrue($updateRejected);
        $this->assertSame('3000.00', (string) $first->fresh()?->volume_per_periode_kg);
    }

    public function test_format_tanggal_salah_pada_create_dan_update_mengembalikan_error_validasi_bukan_500(): void
    {
        $seller = User::factory()->seller()->create();
        $listing = Listing::factory()->create([
            'companies_id_company' => $seller->id_company,
            'volume_kg' => 2000.00,
        ]);
        $schedule = SupplySchedule::factory()->create([
            'listings_id_listings' => $listing->id_listings,
            'frekuensi' => SupplyFrequency::MINGGUAN,
            'volume_per_periode_kg' => 400.00,
            'mulai' => now()->addDay()->toDateString(),
            'selesai' => null,
        ]);

        // Create: format mulai salah & format selesai salah
        $this->actingAs($seller)
            ->post(route('seller.schedules.store'), [
                'listings_id_listings' => $listing->id_listings,
                'frekuensi' => SupplyFrequency::MINGGUAN->value,
                'volume_per_periode_kg' => 400.00,
                'mulai' => 'tanggal-tidak-valid',
                'selesai' => 'bukan-tanggal',
            ])
            ->assertSessionHasErrors(['mulai', 'selesai']);

        $this->assertSame(1, SupplySchedule::where('listings_id_listings', $listing->id_listings)->count());

        // Update: format mulai & selesai salah tidak melempar HTTP 500 dan tidak mengubah DB
        $this->actingAs($seller)
            ->put(route('seller.schedules.update', $schedule), [
                'frekuensi' => SupplyFrequency::MINGGUAN->value,
                'volume_per_periode_kg' => 500.00,
                'mulai' => '99-99-9999',
                'selesai' => 'abc-def',
            ])
            ->assertSessionHasErrors(['mulai', 'selesai']);

        $this->assertDatabaseHas('supply_schedules', [
            'id_supply_schedule' => $schedule->id_supply_schedule,
            'volume_per_periode_kg' => '400.00',
        ]);
    }

    public function test_jadwal_kedaluwarsa_dikeluarkan_dari_pasokan_aktif_tetapi_riwayat_kalender_terjaga(): void
    {
        $todayJakarta = Carbon::today('Asia/Jakarta');
        $yesterdayJakarta = $todayJakarta->copy()->subDay();
        $pastMonth = $todayJakarta->copy()->subMonthNoOverflow();

        $seller = User::factory()->seller()->create();
        $buyer = User::factory()->buyer()->create();
        $listing = Listing::factory()->create([
            'companies_id_company' => $seller->id_company,
            'status' => 'PUBLISHED',
            'volume_kg' => 5000.00,
        ]);

        // 1. Kedaluwarsa kemarin -> tidak aktif lagi, namun tetap ada di kalender bulan lampau
        $expired = SupplySchedule::factory()->create([
            'listings_id_listings' => $listing->id_listings,
            'frekuensi' => SupplyFrequency::MINGGUAN,
            'volume_per_periode_kg' => 111.11,
            'mulai' => $pastMonth->copy()->startOfMonth()->toDateString(),
            'selesai' => $yesterdayJakarta->toDateString(),
            'status' => SupplyScheduleStatus::AKTIF,
        ]);

        // 2. Selesai hari ini -> masih termasuk aktif
        $endsToday = SupplySchedule::factory()->create([
            'listings_id_listings' => $listing->id_listings,
            'frekuensi' => SupplyFrequency::MINGGUAN,
            'volume_per_periode_kg' => 222.22,
            'mulai' => $todayJakarta->toDateString(),
            'selesai' => $todayJakarta->toDateString(),
            'status' => SupplyScheduleStatus::AKTIF,
        ]);

        // 3. Selesai kosong (berkelanjutan) -> aktif
        $openEnded = SupplySchedule::factory()->create([
            'listings_id_listings' => $listing->id_listings,
            'frekuensi' => SupplyFrequency::BULANAN,
            'volume_per_periode_kg' => 333.33,
            'mulai' => $todayJakarta->copy()->addDay()->toDateString(),
            'selesai' => null,
            'status' => SupplyScheduleStatus::AKTIF,
        ]);

        // 4. Dihentikan -> tidak aktif
        $stopped = SupplySchedule::factory()->stopped()->create([
            'listings_id_listings' => $listing->id_listings,
            'frekuensi' => SupplyFrequency::MINGGUAN,
            'volume_per_periode_kg' => 444.44,
            'mulai' => $todayJakarta->toDateString(),
            'selesai' => null,
        ]);

        // Katalog Buyer hanya menampilkan endsToday dan openEnded
        $catalogResponse = $this->actingAs($buyer)->get(route('catalog.show', $listing));
        $catalogResponse->assertOk()
            ->assertSee('222,22 kg')
            ->assertSee('333,33 kg')
            ->assertDontSee('111,11 kg')
            ->assertDontSee('444,44 kg');

        // Detail listing Seller juga hanya menampilkan yang aktif dan belum kedaluwarsa
        $this->actingAs($seller)
            ->get(route('seller.listings.show', $listing))
            ->assertOk()
            ->assertSee('222,22 kg')
            ->assertSee('333,33 kg')
            ->assertDontSee('111,11 kg')
            ->assertDontSee('444,44 kg');

        // Ringkasan aktif = 2 (endsToday + openEnded), bukan 3
        $service = app(SupplyScheduleService::class);
        $dashboard = $service->getSellerDashboardData((int) $seller->id_company, [
            'bulan' => $pastMonth->format('Y-m'),
        ], $todayJakarta);

        $this->assertSame(2, $dashboard['summary']['aktif_count']);
        $this->assertSame(1, $dashboard['summary']['dihentikan_count']);

        // Kalender bulan lampau tetap memuat periode historis jadwal yang selesai kemarin
        $pastEventsCount = collect($dashboard['calendar']['weeks'])
            ->flatten(1)
            ->flatMap(fn ($day) => $day['events'])
            ->where('schedule_id', $expired->id_supply_schedule)
            ->count();
        $this->assertGreaterThan(0, $pastEventsCount);
        $this->assertSame(SupplyScheduleStatus::AKTIF, $expired->fresh()?->status);
        $this->assertNotNull($endsToday->fresh());
        $this->assertNotNull($openEnded->fresh());
        $this->assertNotNull($stopped->fresh());
    }

    public function test_dialog_kaca_penghentian_dan_presisi_volume_dua_desimal(): void
    {
        $seller = User::factory()->seller()->create();
        $buyer = User::factory()->buyer()->create();
        $listing = Listing::factory()->create([
            'companies_id_company' => $seller->id_company,
            'status' => 'PUBLISHED',
            'judul' => 'Serpih HDPE Bersih',
            'volume_kg' => 1000.00,
        ]);

        SupplySchedule::factory()->create([
            'listings_id_listings' => $listing->id_listings,
            'frekuensi' => SupplyFrequency::MINGGUAN,
            'volume_per_periode_kg' => 456.78,
            'mulai' => now()->toDateString(),
            'selesai' => null,
            'status' => SupplyScheduleStatus::AKTIF,
        ]);

        SupplySchedule::factory()->create([
            'listings_id_listings' => $listing->id_listings,
            'frekuensi' => SupplyFrequency::BULANAN,
            'volume_per_periode_kg' => 0.01,
            'mulai' => now()->addDay()->toDateString(),
            'selesai' => null,
            'status' => SupplyScheduleStatus::AKTIF,
        ]);

        // Seller index: ada dialog Kaca (tanpa confirm native), urutan Batal sebelum Hentikan, dan desimal terjaga
        $indexResponse = $this->actingAs($seller)->get(route('seller.schedules.index'));
        $indexResponse->assertOk()
            ->assertDontSee('onsubmit="return confirm', false)
            ->assertDontSee('@js(', false)
            ->assertDontSee('handleStopDialogKeydown', false)
            ->assertSee('role="dialog"', false)
            ->assertSee('glass-strong', false)
            ->assertSee('var(--scrim)', false)
            ->assertSee('x-trap.noscroll="stopDialog.open"', false)
            ->assertSee('Hentikan jadwal pasokan?')
            ->assertSee('tidak dapat diaktifkan kembali')
            ->assertSee('456,78 kg')
            ->assertSee('0,01 kg');

        $html = $indexResponse->getContent() ?: '';
        $batalPos = strpos($html, 'x-ref="cancelStopBtn"');
        $hentikanPos = strpos($html, 'x-ref="confirmStopBtn"');
        $this->assertNotFalse($batalPos);
        $this->assertNotFalse($hentikanPos);
        $this->assertLessThan($hentikanPos, $batalPos);

        // Buyer katalog: 456,78 kg dan 0,01 kg tampil persis
        $this->actingAs($buyer)
            ->get(route('catalog.show', $listing))
            ->assertOk()
            ->assertSee('456,78 kg')
            ->assertSee('0,01 kg');
    }

    public function test_regresi_kapasitas_desimal_eksak_pada_http_create_dan_update(): void
    {
        $seller = User::factory()->seller()->create();
        $listing = Listing::factory()->create([
            'companies_id_company' => $seller->id_company,
            'volume_kg' => '0.30',
        ]);

        $startDate = now()->addDays(2)->toDateString();
        $endDate = now()->addMonths(2)->toDateString();

        SupplySchedule::factory()->weekly()->create([
            'listings_id_listings' => $listing->id_listings,
            'volume_per_periode_kg' => '0.10',
            'mulai' => $startDate,
            'selesai' => $endDate,
            'status' => SupplyScheduleStatus::AKTIF,
        ]);

        // Jalur HTTP create: lebih dari 2 angka desimal ditolak
        $this->actingAs($seller)
            ->post(route('seller.schedules.store'), [
                'listings_id_listings' => $listing->id_listings,
                'frekuensi' => SupplyFrequency::MINGGUAN->value,
                'volume_per_periode_kg' => '0.123',
                'mulai' => $startDate,
                'selesai' => $endDate,
            ])
            ->assertSessionHasErrors(['volume_per_periode_kg']);

        // Jalur HTTP create: 0.10 + 0.21 = 0.31 > 0.30 ditolak
        $this->actingAs($seller)
            ->post(route('seller.schedules.store'), [
                'listings_id_listings' => $listing->id_listings,
                'frekuensi' => SupplyFrequency::MINGGUAN->value,
                'volume_per_periode_kg' => '0.21',
                'mulai' => $startDate,
                'selesai' => $endDate,
            ])
            ->assertSessionHasErrors(['volume_per_periode_kg']);

        // Jalur HTTP create: 0.10 + 0.20 = 0.30 tepat di batas diterima
        $this->actingAs($seller)
            ->post(route('seller.schedules.store'), [
                'listings_id_listings' => $listing->id_listings,
                'frekuensi' => SupplyFrequency::MINGGUAN->value,
                'volume_per_periode_kg' => '0.20',
                'mulai' => $startDate,
                'selesai' => $endDate,
            ])
            ->assertRedirect(route('seller.schedules.index'));

        /** @var SupplySchedule $created */
        $created = SupplySchedule::query()
            ->where('listings_id_listings', $listing->id_listings)
            ->orderByDesc('id_supply_schedule')
            ->firstOrFail();

        $this->assertSame('0.20', number_format((float) $created->volume_per_periode_kg, 2, '.', ''));

        // Jalur HTTP update: lebih dari 2 angka desimal ditolak
        $this->actingAs($seller)
            ->put(route('seller.schedules.update', $created), [
                'frekuensi' => SupplyFrequency::MINGGUAN->value,
                'volume_per_periode_kg' => '0.123',
                'mulai' => $startDate,
                'selesai' => $endDate,
            ])
            ->assertSessionHasErrors(['volume_per_periode_kg']);

        // Jalur HTTP update: 0.10 + 0.21 = 0.31 > 0.30 ditolak
        $this->actingAs($seller)
            ->put(route('seller.schedules.update', $created), [
                'frekuensi' => SupplyFrequency::MINGGUAN->value,
                'volume_per_periode_kg' => '0.21',
                'mulai' => $startDate,
                'selesai' => $endDate,
            ])
            ->assertSessionHasErrors(['volume_per_periode_kg']);

        // Jalur HTTP update: 0.10 + 0.20 = 0.30 tetap diterima (jadwal sendiri dikecualikan)
        $this->actingAs($seller)
            ->put(route('seller.schedules.update', $created), [
                'frekuensi' => SupplyFrequency::BULANAN->value,
                'volume_per_periode_kg' => '0.20',
                'mulai' => $startDate,
                'selesai' => $endDate,
            ])
            ->assertRedirect(route('seller.schedules.index'));

        $created->refresh();
        $this->assertSame('0.20', number_format((float) $created->volume_per_periode_kg, 2, '.', ''));
        $this->assertSame(SupplyFrequency::BULANAN, $created->frekuensi);
    }

    public function test_regresi_kapasitas_desimal_eksak_pada_service_setelah_lock(): void
    {
        $seller = User::factory()->seller()->create();
        $listing = Listing::factory()->create([
            'companies_id_company' => $seller->id_company,
            'volume_kg' => '0.30',
        ]);

        $startDate = now()->addDays(2)->toDateString();
        $endDate = now()->addMonths(2)->toDateString();

        SupplySchedule::factory()->weekly()->create([
            'listings_id_listings' => $listing->id_listings,
            'volume_per_periode_kg' => '0.10',
            'mulai' => $startDate,
            'selesai' => $endDate,
            'status' => SupplyScheduleStatus::AKTIF,
        ]);

        $service = app(SupplyScheduleService::class);

        $created = $service->createSchedule([
            'listings_id_listings' => $listing->id_listings,
            'frekuensi' => SupplyFrequency::MINGGUAN->value,
            'volume_per_periode_kg' => '0.20',
            'mulai' => $startDate,
            'selesai' => $endDate,
        ]);

        $this->assertSame('0.20', number_format((float) $created->volume_per_periode_kg, 2, '.', ''));

        $this->expectException(ValidationException::class);
        $service->updateSchedule($created, [
            'frekuensi' => SupplyFrequency::MINGGUAN->value,
            'volume_per_periode_kg' => '0.21',
            'mulai' => $startDate,
            'selesai' => $endDate,
        ]);
    }

    public function test_regresi_jadwal_lama_volume_null_diperlakukan_sebagai_nol(): void
    {
        $seller = User::factory()->seller()->create();
        $listing = Listing::factory()->create([
            'companies_id_company' => $seller->id_company,
            'volume_kg' => '100.00',
        ]);

        $startDate = now()->addDays(2)->toDateString();
        $endDate = now()->addMonths(2)->toDateString();

        SupplySchedule::factory()->weekly()->create([
            'listings_id_listings' => $listing->id_listings,
            'volume_per_periode_kg' => null,
            'mulai' => $startDate,
            'selesai' => $endDate,
            'status' => SupplyScheduleStatus::AKTIF,
        ]);

        // Jalur HTTP create: record lama NULL dianggap 0 sehingga 60.00 diterima tanpa HTTP 500
        $this->actingAs($seller)
            ->post(route('seller.schedules.store'), [
                'listings_id_listings' => $listing->id_listings,
                'frekuensi' => SupplyFrequency::MINGGUAN->value,
                'volume_per_periode_kg' => '60.00',
                'mulai' => $startDate,
                'selesai' => $endDate,
            ])
            ->assertRedirect(route('seller.schedules.index'));

        // Jalur HTTP create melebihi kapasitas tetap ditolak pada volume_per_periode_kg
        $this->actingAs($seller)
            ->post(route('seller.schedules.store'), [
                'listings_id_listings' => $listing->id_listings,
                'frekuensi' => SupplyFrequency::MINGGUAN->value,
                'volume_per_periode_kg' => '41.00',
                'mulai' => $startDate,
                'selesai' => $endDate,
            ])
            ->assertSessionHasErrors(['volume_per_periode_kg']);

        // Jalur service di dalam transaksi: sisa kuota tepat 40.00 diterima
        $serviceSchedule = app(SupplyScheduleService::class)->createSchedule([
            'listings_id_listings' => $listing->id_listings,
            'frekuensi' => SupplyFrequency::BULANAN->value,
            'volume_per_periode_kg' => '40.00',
            'mulai' => $startDate,
            'selesai' => $endDate,
        ]);

        $this->assertSame('40.00', number_format((float) $serviceSchedule->volume_per_periode_kg, 2, '.', ''));
    }

    public function test_regresi_batas_maksimum_decimal_12_2_pada_http_dan_service(): void
    {
        $seller = User::factory()->seller()->create();
        $listing = Listing::factory()->create([
            'companies_id_company' => $seller->id_company,
            'volume_kg' => '9999999999.99',
        ]);

        $startDate = now()->addDays(2)->toDateString();
        $endDate = now()->addMonths(2)->toDateString();

        // HTTP create persis di atas batas DECIMAL(12,2) dan angka sangat besar
        foreach (['10000000000.00', '99999999999999999999999999.00'] as $oversized) {
            $this->actingAs($seller)
                ->post(route('seller.schedules.store'), [
                    'listings_id_listings' => $listing->id_listings,
                    'frekuensi' => SupplyFrequency::MINGGUAN->value,
                    'volume_per_periode_kg' => $oversized,
                    'mulai' => $startDate,
                    'selesai' => $endDate,
                ])
                ->assertSessionHasErrors(['volume_per_periode_kg']);
        }

        $this->assertDatabaseCount('supply_schedules', 0);

        // Buat jadwal valid untuk menguji jalur HTTP update
        $schedule = SupplySchedule::factory()->weekly()->create([
            'listings_id_listings' => $listing->id_listings,
            'volume_per_periode_kg' => '100.00',
            'mulai' => $startDate,
            'selesai' => $endDate,
            'status' => SupplyScheduleStatus::AKTIF,
        ]);

        foreach (['10000000000.00', '99999999999999999999999999.00'] as $oversized) {
            $this->actingAs($seller)
                ->put(route('seller.schedules.update', $schedule), [
                    'frekuensi' => SupplyFrequency::MINGGUAN->value,
                    'volume_per_periode_kg' => $oversized,
                    'mulai' => $startDate,
                    'selesai' => $endDate,
                ])
                ->assertSessionHasErrors(['volume_per_periode_kg']);
        }

        $schedule->refresh();
        $this->assertSame('100.00', number_format((float) $schedule->volume_per_periode_kg, 2, '.', ''));

        // Jalur service langsung juga menolak angka di luar rentang secara terkendali
        $service = app(SupplyScheduleService::class);
        foreach (['10000000000.00', '1e25'] as $oversized) {
            try {
                $service->createSchedule([
                    'listings_id_listings' => $listing->id_listings,
                    'frekuensi' => SupplyFrequency::MINGGUAN->value,
                    'volume_per_periode_kg' => $oversized,
                    'mulai' => $startDate,
                    'selesai' => $endDate,
                ]);
                $this->fail('Seharusnya melempar ValidationException untuk volume '.$oversized);
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('volume_per_periode_kg', $e->errors());
            }
        }
    }

    public function test_katalog_buyer_menampilkan_skor_mitra_dan_jadwal_pasokan_setelah_merge(): void
    {
        $seller = User::factory()->seller()->create();
        $buyer = User::factory()->buyer()->create();
        $listing = Listing::factory()->create([
            'companies_id_company' => $seller->id_company,
            'volume_kg' => '500.00',
            'status' => 'PUBLISHED',
        ]);

        SupplySchedule::factory()->weekly()->create([
            'listings_id_listings' => $listing->id_listings,
            'volume_per_periode_kg' => '125.50',
            'mulai' => now()->addDay()->toDateString(),
            'selesai' => now()->addMonth()->toDateString(),
            'status' => SupplyScheduleStatus::AKTIF,
        ]);

        $this->actingAs($buyer)
            ->get(route('catalog.index'))
            ->assertOk()
            ->assertViewHas('partnerScores');

        $this->actingAs($buyer)
            ->get(route('catalog.show', $listing))
            ->assertOk()
            ->assertViewHasAll(['listing', 'partnerScore', 'schedules'])
            ->assertSee('Skor Mitra')
            ->assertSee('125,5 kg');
    }
}
