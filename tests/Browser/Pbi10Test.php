<?php

namespace Tests\Browser;

use App\Enums\OrderStatus;
use App\Enums\SupplyFrequency;
use App\Enums\SupplyScheduleStatus;
use App\Models\Category;
use App\Models\Company;
use App\Models\Listing;
use App\Models\PurchaseOrder;
use App\Models\RfqContract;
use App\Models\SupplySchedule;
use App\Models\User;
use App\Support\Format;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use PHPUnit\Framework\Attributes\Group;
use Tests\Browser\Concerns\BuildsFulfillmentFixtures;
use Tests\DuskTestCase;

/**
 * Tes browser PBI-10 (SYM-14): Jadwal Pasokan Berkala — skenario P0 dan P1 prioritas.
 */
#[Group('SYM-14')]
class Pbi10Test extends DuskTestCase
{
    use BuildsFulfillmentFixtures;

    public function test_dsk_pbi10_001_seller_dapat_membuat_jadwal_mingguan_dan_melihat_proyeksi(): void
    {
        $seller = $this->makeActor('SELLER');
        $listing = $this->makeListing($seller['user']->company, 1000.00);
        $today = Carbon::today('Asia/Jakarta');
        $end = $today->copy()->addDays(14);

        $this->browse(function (Browser $browser) use ($seller, $listing, $today, $end): void {
            $this->signInFresh($browser, $seller);

            $browser->visitRoute('seller.schedules.create')
                ->waitFor('#listings_id_listings')
                ->select('#listings_id_listings', (string) $listing->id_listings)
                ->select('#frekuensi', SupplyFrequency::MINGGUAN->value)
                ->clear('#volume_per_periode_kg')
                ->type('#volume_per_periode_kg', '100');

            $this->setDateInput($browser, '#mulai', $today->toDateString());
            $this->setDateInput($browser, '#selesai', $end->toDateString());

            $browser->click('form[action$="/seller/jadwal-pasokan"] button[type="submit"]')
                ->waitForLocation('/seller/jadwal-pasokan')
                ->assertSee('Jadwal pasokan berkala berhasil dibuat.')
                ->refresh()
                ->waitForText($listing->judul)
                ->assertSee('300 kg')
                ->with('[data-table][aria-label="Daftar jadwal pasokan berkala"]', function (Browser $table) use ($listing): void {
                    $table->assertSee($listing->judul)
                        ->assertSee('Mingguan')
                        ->assertSee('100 kg')
                        ->assertSee('Aktif');
                });
        });

        $created = SupplySchedule::query()
            ->where('listings_id_listings', $listing->id_listings)
            ->sole();

        $this->assertSame('100.00', (string) $created->volume_per_periode_kg);
        $this->assertSame(SupplyFrequency::MINGGUAN, $created->frekuensi);
        $this->assertSame(SupplyScheduleStatus::AKTIF, $created->status);
        $this->assertSame($today->toDateString(), $created->mulai?->toDateString());
        $this->assertSame($end->toDateString(), $created->selesai?->toDateString());
    }

    public function test_dsk_pbi10_011_jadwal_baru_tepat_batas_kapasitas_diterima(): void
    {
        $seller = $this->makeActor('SELLER');
        $listing = $this->makeListing($seller['user']->company, 1000.00);
        $today = Carbon::today('Asia/Jakarta');

        SupplySchedule::factory()->weekly()->create([
            'listings_id_listings' => $listing->id_listings,
            'volume_per_periode_kg' => '700.00',
            'mulai' => $today->toDateString(),
            'selesai' => $today->copy()->addDays(7)->toDateString(),
            'status' => SupplyScheduleStatus::AKTIF,
        ]);

        $this->browse(function (Browser $browser) use ($seller, $listing, $today): void {
            $this->signInFresh($browser, $seller);

            $browser->visitRoute('seller.schedules.create')
                ->waitFor('#listings_id_listings')
                ->select('#listings_id_listings', (string) $listing->id_listings)
                ->select('#frekuensi', SupplyFrequency::MINGGUAN->value)
                ->clear('#volume_per_periode_kg')
                ->type('#volume_per_periode_kg', '300');

            $this->setDateInput($browser, '#mulai', $today->copy()->addDays(7)->toDateString());
            $this->setDateInput($browser, '#selesai', $today->copy()->addDays(14)->toDateString());

            $browser->click('form[action$="/seller/jadwal-pasokan"] button[type="submit"]')
                ->waitForLocation('/seller/jadwal-pasokan')
                ->assertSee('Jadwal pasokan berkala berhasil dibuat.')
                ->visitRoute('seller.schedules.index')
                ->waitForText('300 kg', 10);
        });

        $activeSchedules = SupplySchedule::query()
            ->where('listings_id_listings', $listing->id_listings)
            ->where('status', SupplyScheduleStatus::AKTIF->value)
            ->get();

        $this->assertCount(2, $activeSchedules);
    }

    public function test_dsk_pbi10_012_jadwal_baru_melebihi_sisa_kuota_ditolak(): void
    {
        $seller = $this->makeActor('SELLER');
        $listing = $this->makeListing($seller['user']->company, 1000.00);
        $today = Carbon::today('Asia/Jakarta');

        SupplySchedule::factory()->weekly()->create([
            'listings_id_listings' => $listing->id_listings,
            'volume_per_periode_kg' => '700.00',
            'mulai' => $today->toDateString(),
            'selesai' => $today->copy()->addDays(7)->toDateString(),
            'status' => SupplyScheduleStatus::AKTIF,
        ]);

        $beforeCount = SupplySchedule::query()
            ->where('listings_id_listings', $listing->id_listings)
            ->count();

        $this->browse(function (Browser $browser) use ($seller, $listing, $today): void {
            $this->signInFresh($browser, $seller);

            $browser->visitRoute('seller.schedules.create')
                ->waitFor('#listings_id_listings')
                ->select('#listings_id_listings', (string) $listing->id_listings)
                ->select('#frekuensi', SupplyFrequency::MINGGUAN->value)
                ->clear('#volume_per_periode_kg')
                ->type('#volume_per_periode_kg', '300.01');

            $this->setDateInput($browser, '#mulai', $today->copy()->addDays(7)->toDateString());
            $this->setDateInput($browser, '#selesai', $today->copy()->addDays(14)->toDateString());

            $browser->click('form[action$="/seller/jadwal-pasokan"] button[type="submit"]')
                ->waitForLocation('/seller/jadwal-pasokan/buat')
                ->waitForText('300 kg')
                ->assertSee('sisa kuota jadwal tersedia: 300 kg');
        });

        $this->assertSame(
            $beforeCount,
            SupplySchedule::query()->where('listings_id_listings', $listing->id_listings)->count()
        );
    }

    public function test_dsk_pbi10_017_ubah_jadwal_tidak_memengaruhi_po_yang_sudah_ada(): void
    {
        $seller = $this->makeActor('SELLER');
        $buyer = $this->makeActor('BUYER');
        $listing = $this->makeListing($seller['user']->company, 1000.00);
        $today = Carbon::today('Asia/Jakarta');

        $schedule = SupplySchedule::factory()->weekly()->create([
            'listings_id_listings' => $listing->id_listings,
            'volume_per_periode_kg' => '100.00',
            'mulai' => $today->toDateString(),
            'selesai' => $today->copy()->addDays(21)->toDateString(),
            'status' => SupplyScheduleStatus::AKTIF,
        ]);

        $contract = RfqContract::factory()->disepakati(50.00, 2000.00)->create([
            'listings_id_listings' => $listing->id_listings,
            'companies_id_company' => $buyer['user']->company->id_company,
        ]);

        $order = PurchaseOrder::factory()->create([
            'volume_kg' => '50.00',
            'harga_per_kg' => '2000.00',
            'toleransi_persen' => '5.00',
            'kadar_air_maks_persen' => '12.00',
            'toleransi_kadar_air_poin' => '2.00',
            'status' => OrderStatus::DIKONFIRMASI,
            'rfq_contracts_id_rfq_contract' => $contract->id_rfq_contract,
            'companies_id_seller' => $seller['user']->company->id_company,
            'companies_id_buyer' => $buyer['user']->company->id_company,
        ]);

        $this->browse(function (Browser $browser) use ($seller, $schedule, $order): void {
            $this->signInFresh($browser, $seller);

            $browser->visitRoute('seller.schedules.edit', $schedule)
                ->waitFor('#frekuensi')
                ->select('#frekuensi', SupplyFrequency::BULANAN->value)
                ->clear('#volume_per_periode_kg')
                ->type('#volume_per_periode_kg', '200')
                ->click("form[action$=\"/seller/jadwal-pasokan/{$schedule->id_supply_schedule}\"] button[type=\"submit\"]")
                ->waitForLocation('/seller/jadwal-pasokan')
                ->assertSee('Jadwal pasokan berhasil diperbarui. Perubahan tidak memengaruhi periode yang sudah dipesan.')
                ->refresh()
                ->waitForText('Bulanan')
                ->assertSee('200 kg')
                ->visitRoute('po.show', $order)
                ->waitForText(Format::kg(50))
                ->assertSee(Format::kg(50));
        });

        $schedule->refresh();
        $order->refresh();

        $this->assertSame(SupplyFrequency::BULANAN, $schedule->frekuensi);
        $this->assertSame('200.00', (string) $schedule->volume_per_periode_kg);
        $this->assertSame('50.00', (string) $order->volume_kg);
    }

    public function test_dsk_pbi10_018_batal_pada_dialog_penghentian_menjaga_jadwal_tetap_aktif(): void
    {
        $seller = $this->makeActor('SELLER');
        $listing = $this->makeListing($seller['user']->company, 1000.00);
        $today = Carbon::today('Asia/Jakarta');

        $schedule = SupplySchedule::factory()->weekly()->create([
            'listings_id_listings' => $listing->id_listings,
            'volume_per_periode_kg' => '150.00',
            'mulai' => $today->toDateString(),
            'selesai' => $today->copy()->addDays(14)->toDateString(),
            'status' => SupplyScheduleStatus::AKTIF,
        ]);

        $this->browse(function (Browser $browser) use ($seller, $listing): void {
            $this->signInFresh($browser, $seller);

            $browser->visitRoute('seller.schedules.index')
                ->waitFor('button[data-stop-payload]', 10)
                ->pause(400)
                ->click('button[data-stop-payload]')
                ->waitForText('Hentikan jadwal pasokan?', 10)
                ->pause(250)
                ->click('[x-ref="cancelStopBtn"]')
                ->waitUntilMissing('#stop-schedule-title')
                ->with('[data-table][aria-label="Daftar jadwal pasokan berkala"]', function (Browser $table) use ($listing): void {
                    $table->assertSee($listing->judul)->assertSee('Aktif');
                });
        });

        $schedule->refresh();
        $this->assertSame(SupplyScheduleStatus::AKTIF, $schedule->status);
    }

    public function test_dsk_pbi10_019_konfirmasi_penghentian_menjadikan_jadwal_tidak_dapat_diubah(): void
    {
        $seller = $this->makeActor('SELLER');
        $listing = $this->makeListing($seller['user']->company, 1000.00);
        $today = Carbon::today('Asia/Jakarta');

        $schedule = SupplySchedule::factory()->weekly()->create([
            'listings_id_listings' => $listing->id_listings,
            'volume_per_periode_kg' => '150.00',
            'mulai' => $today->toDateString(),
            'selesai' => $today->copy()->addDays(14)->toDateString(),
            'status' => SupplyScheduleStatus::AKTIF,
        ]);

        $this->browse(function (Browser $browser) use ($seller, $listing, $schedule): void {
            $this->signInFresh($browser, $seller);

            $browser->visitRoute('seller.schedules.index')
                ->waitFor('button[data-stop-payload]', 10)
                ->pause(400)
                ->click('button[data-stop-payload]')
                ->waitForText('Hentikan jadwal pasokan?', 10)
                ->pause(250)
                ->click('[x-ref="confirmStopBtn"]')
                ->waitForLocation('/seller/jadwal-pasokan')
                ->assertSee('Jadwal pasokan berhasil dihentikan.')
                ->refresh()
                ->waitForText($listing->judul)
                ->with('[data-table][aria-label="Daftar jadwal pasokan berkala"]', function (Browser $table) use ($listing, $schedule): void {
                    $table->assertSee($listing->judul)
                        ->assertSee('Dihentikan')
                        ->assertMissing("a[href$=\"/seller/jadwal-pasokan/{$schedule->id_supply_schedule}/ubah\"]");
                });
        });

        $schedule->refresh();
        $this->assertSame(SupplyScheduleStatus::DIHENTIKAN, $schedule->status);
    }

    public function test_dsk_pbi10_020_buyer_melihat_jadwal_aktif_pada_detail_katalog(): void
    {
        $seller = $this->makeActor('SELLER');
        $buyer = $this->makeActor('BUYER');
        $listing = $this->makeListing($seller['user']->company, 1000.00);
        $today = Carbon::today('Asia/Jakarta');

        SupplySchedule::factory()->weekly()->create([
            'listings_id_listings' => $listing->id_listings,
            'volume_per_periode_kg' => '100.00',
            'mulai' => $today->toDateString(),
            'selesai' => $today->copy()->addDays(14)->toDateString(),
            'status' => SupplyScheduleStatus::AKTIF,
        ]);

        $this->browse(function (Browser $browser) use ($buyer, $listing): void {
            $this->signInFresh($browser, $buyer);

            $browser->visitRoute('catalog.show', $listing)
                ->waitForText('Jadwal Pasokan Berkala')
                ->assertSee('Aktif')
                ->assertSee('Mingguan')
                ->assertSee('100 kg')
                ->assertSee('Perkiraan pasokan berikutnya:');
        });
    }

    /**
     * Pastikan cookie pada origin aplikasi bersih sebelum login aktor baru.
     *
     * @param  array{user: User, password: string}  $actor
     */
    private function signInFresh(Browser $browser, array $actor): void
    {
        $browser->visit('/login');
        $this->signInActor($browser, $actor);
    }

    private function makeListing(Company $sellerCompany, float $volumeKg = 1000.00): Listing
    {
        $category = Category::factory()->create();

        return Listing::factory()->create([
            'companies_id_company' => $sellerCompany->id_company,
            'categories_id_categories' => $category->id_categories,
            'judul' => 'Scrap Jadwal '.Str::upper(Str::random(5)),
            'volume_kg' => number_format($volumeKg, 2, '.', ''),
            'stok_kg' => number_format($volumeKg, 2, '.', ''),
            'status' => 'PUBLISHED',
        ]);
    }

    private function setDateInput(Browser $browser, string $selector, string $isoDate): void
    {
        $browser->script([
            "const el = document.querySelector('{$selector}'); el.value = '{$isoDate}'; el.dispatchEvent(new Event('input', { bubbles: true })); el.dispatchEvent(new Event('change', { bubbles: true }));",
        ]);
    }
}
