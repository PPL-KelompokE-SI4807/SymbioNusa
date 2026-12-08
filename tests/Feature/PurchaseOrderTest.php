<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\RfqStatus;
use App\Models\Category;
use App\Models\Company;
use App\Models\Inspection;
use App\Models\Listing;
use App\Models\PurchaseOrder;
use App\Models\RfqContract;
use App\Models\RfqOffer;
use App\Models\User;
use App\Services\OrderStateMachine;
use App\Services\Po\PoService;
use App\Support\Format;
use DomainException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-9')]
class PurchaseOrderTest extends TestCase
{
    use DatabaseTransactions;

    protected User $seller;

    protected User $buyer;

    protected User $otherUser;

    protected Company $sellerCompany;

    protected Company $buyerCompany;

    protected Company $otherCompany;

    protected Category $category;

    protected Listing $listing;

    protected RfqContract $agreedRfq;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sellerCompany = Company::factory()->seller()->create();
        $this->buyerCompany = Company::factory()->buyer()->create();
        $this->otherCompany = Company::factory()->buyer()->create();

        $this->seller = User::factory()->seller($this->sellerCompany)->create();
        $this->buyer = User::factory()->buyer($this->buyerCompany)->create();
        $this->otherUser = User::factory()->buyer($this->otherCompany)->create();

        $this->category = Category::factory()->create([
            'nama' => 'Perca Katun Industri',
            'status' => 'AKTIF',
            'is_b3_prohibited' => 0,
            'toleransi_susut_persen' => 5.00,
            'kadar_air_maks_persen' => 12.00,
            'toleransi_kadar_air_poin' => 2.00,
        ]);

        $this->listing = Listing::factory()->create([
            'companies_id_company' => $this->sellerCompany->id_company,
            'categories_id_categories' => $this->category->id_categories,
            'status' => 'PUBLISHED',
            'volume_kg' => 10000.00,
            'stok_kg' => 10000.00,
            'harga_per_kg' => 3500.00,
            'judul' => 'Kain Perca Katun Grade A',
        ]);

        $this->agreedRfq = RfqContract::create([
            'volume_kg_disepakati' => 2000.00,
            'harga_disepakati' => 3200.00,
            'tenggat' => now()->addDays(3),
            'status' => RfqStatus::DISEPAKATI,
            'listings_id_listings' => $this->listing->id_listings,
            'companies_id_company' => $this->buyerCompany->id_company,
        ]);

        RfqOffer::create([
            'volume_kg' => 2000.00,
            'harga_per_kg' => 3200.00,
            'catatan' => 'Harga deal disepakati',
            'urutan' => 1,
            'rfq_contracts_id_rfq_contract' => $this->agreedRfq->id_rfq_contract,
            'companies_id_company' => $this->buyerCompany->id_company,
        ]);
    }

    /**
     * AC 1 & Layar 10, 11: Buyer dapat mengakses daftar PO dan formulir buat PO.
     */
    public function test_buyer_dapat_melihat_halaman_daftar_dan_form_buat_po(): void
    {
        $response = $this->actingAs($this->buyer)->get(route('po.index'));
        $response->assertOk();
        $response->assertSee('Purchase Order');
        $response->assertSee('+ Buat PO');

        $responseCreate = $this->actingAs($this->buyer)->get(route('po.create', ['rfq_id' => $this->agreedRfq->id_rfq_contract]));
        $responseCreate->assertOk();
        $responseCreate->assertSee('Buat Purchase Order');
        $responseCreate->assertSee('Kain Perca Katun Grade A');
    }

    /**
     * AC 1, AC 2, AC 3: Buyer membuat PO, menyalin snapshot toleransi kategori, dan mencatat riwayat awal.
     */
    public function test_buyer_dapat_membuat_po_dengan_snapshot_toleransi_dan_kirim_ke_seller(): void
    {
        $response = $this->actingAs($this->buyer)->post(route('po.store'), [
            'rfq_contracts_id_rfq_contract' => $this->agreedRfq->id_rfq_contract,
            'jarak_km' => 42.5,
            'action' => 'send',
        ]);

        $po = PurchaseOrder::where('rfq_contracts_id_rfq_contract', $this->agreedRfq->id_rfq_contract)->first();
        $this->assertNotNull($po);

        $response->assertRedirect(route('po.show', $po));

        // Verifikasi AC 1: Nilai nominal diambil dari kesepakatan RFQ
        $this->assertEquals('2000.00', $po->volume_kg);
        $this->assertEquals('3200.00', $po->harga_per_kg);
        $this->assertEquals('42.50', $po->jarak_km);
        $this->assertEquals(OrderStatus::MENUNGGU_KONFIRMASI, $po->status);

        // Verifikasi AC 2: Snapshot toleransi kategori tersalin
        $this->assertEquals('5.00', $po->toleransi_persen);
        $this->assertEquals('12.00', $po->kadar_air_maks_persen);
        $this->assertEquals('2.00', $po->toleransi_kadar_air_poin);
        $this->assertEquals(1900.0, $po->minVolumeKg());
        $this->assertEquals(2100.0, $po->maxVolumeKg());
        $this->assertEquals(6400000.0, $po->totalNominal());

        // Verifikasi AC 3: Riwayat order status history tercatat lengkap
        $this->assertDatabaseHas('order_status_history', [
            'purchase_orders_id_purchase_order' => $po->id_purchase_order,
            'dari' => null,
            'ke' => OrderStatus::DRAFT->value,
            'users_id_user' => $this->buyer->id_user,
        ]);

        $this->assertDatabaseHas('order_status_history', [
            'purchase_orders_id_purchase_order' => $po->id_purchase_order,
            'dari' => OrderStatus::DRAFT->value,
            'ke' => OrderStatus::MENUNGGU_KONFIRMASI->value,
            'users_id_user' => $this->buyer->id_user,
        ]);
    }

    /**
     * AC 1 & AC 8: PO tidak dapat dibuat jika RFQ belum disepakati atau sudah memiliki PO.
     */
    public function test_tidak_dapat_membuat_po_dari_rfq_belum_disepakati_atau_duplikat(): void
    {
        $unagreedRfq = RfqContract::create([
            'volume_kg_disepakati' => null,
            'harga_disepakati' => null,
            'tenggat' => now()->addDays(3),
            'status' => RfqStatus::NEGOSIASI,
            'listings_id_listings' => $this->listing->id_listings,
            'companies_id_company' => $this->buyerCompany->id_company,
        ]);

        $response = $this->actingAs($this->buyer)->post(route('po.store'), [
            'rfq_contracts_id_rfq_contract' => $unagreedRfq->id_rfq_contract,
            'action' => 'draft',
        ]);
        $response->assertSessionHasErrors('rfq_contracts_id_rfq_contract');

        // Buat PO pertama yang valid
        $this->actingAs($this->buyer)->post(route('po.store'), [
            'rfq_contracts_id_rfq_contract' => $this->agreedRfq->id_rfq_contract,
            'action' => 'draft',
        ]);

        // Daftar RFQ harus menampilkan tombol 'Lihat PO' dan tidak lagi menampilkan 'Buat PO'
        $responseRfqIndex = $this->actingAs($this->buyer)->get(route('rfq.index'));
        $responseRfqIndex->assertOk();
        $responseRfqIndex->assertSee('Lihat PO');

        // Coba buat PO kedua untuk RFQ yang sama (harus ditolak karena unik)
        $responseDuplicate = $this->actingAs($this->buyer)->post(route('po.store'), [
            'rfq_contracts_id_rfq_contract' => $this->agreedRfq->id_rfq_contract,
            'action' => 'draft',
        ]);
        $responseDuplicate->assertSessionHasErrors('rfq_contracts_id_rfq_contract');
    }

    /**
     * AC 3: OrderStateMachine memvalidasi aturan transisi dan mencatat ke audit log order_status_history.
     */
    public function test_order_state_machine_menjaga_aturan_transisi_dan_mencatat_riwayat(): void
    {
        $po = PurchaseOrder::factory()->draft()->create([
            'rfq_contracts_id_rfq_contract' => $this->agreedRfq->id_rfq_contract,
            'companies_id_seller' => $this->sellerCompany->id_company,
            'companies_id_buyer' => $this->buyerCompany->id_company,
        ]);

        // Transisi tidak valid: DRAFT langsung ke SELESAI
        $this->expectException(DomainException::class);
        OrderStateMachine::transition($po, OrderStatus::SELESAI, $this->buyer);
    }

    /**
     * AC 4: Seller dapat mengonfirmasi PO, row listing di-lock, dan stok berkurang.
     */
    public function test_seller_mengonfirmasi_po_dan_stok_listing_direservasi(): void
    {
        $po = PurchaseOrder::factory()->create([
            'status' => OrderStatus::DRAFT,
            'volume_kg' => '2500.00',
            'rfq_contracts_id_rfq_contract' => $this->agreedRfq->id_rfq_contract,
            'companies_id_seller' => $this->sellerCompany->id_company,
            'companies_id_buyer' => $this->buyerCompany->id_company,
        ]);
        OrderStateMachine::transition($po, OrderStatus::MENUNGGU_KONFIRMASI, $this->buyer);

        $stokAwal = (float) $this->listing->stok_kg; // 10000.00

        $response = $this->actingAs($this->seller)->post(route('po.confirm', $po));
        $response->assertRedirect(route('po.show', $po));
        $response->assertSessionHas('status');

        $po->refresh();
        $this->listing->refresh();

        // Status PO berubah ke DIKONFIRMASI
        $this->assertEquals(OrderStatus::DIKONFIRMASI, $po->status);

        // Stok listing berkurang sejumlah volume PO
        $this->assertEquals($stokAwal - 2500.00, (float) $this->listing->stok_kg);

        // Status history mencatat transisi
        $this->assertDatabaseHas('order_status_history', [
            'purchase_orders_id_purchase_order' => $po->id_purchase_order,
            'dari' => OrderStatus::MENUNGGU_KONFIRMASI->value,
            'ke' => OrderStatus::DIKONFIRMASI->value,
            'users_id_user' => $this->seller->id_user,
        ]);
    }

    /**
     * AC 5: Konfirmasi ditolak bila stok listing tidak mencukupi volume PO.
     */
    public function test_konfirmasi_po_gagal_bila_stok_listing_tidak_mencukupi(): void
    {
        // Ubah stok listing menjadi hanya 1.000 kg
        $this->listing->stok_kg = 1000.00;
        $this->listing->save();

        $po = PurchaseOrder::factory()->create([
            'status' => OrderStatus::DRAFT,
            'volume_kg' => '2000.00', // Butuh 2.000 kg
            'rfq_contracts_id_rfq_contract' => $this->agreedRfq->id_rfq_contract,
            'companies_id_seller' => $this->sellerCompany->id_company,
            'companies_id_buyer' => $this->buyerCompany->id_company,
        ]);
        OrderStateMachine::transition($po, OrderStatus::MENUNGGU_KONFIRMASI, $this->buyer);

        $response = $this->actingAs($this->seller)->post(route('po.confirm', $po));
        $response->assertSessionHasErrors('stok');

        $po->refresh();
        $this->listing->refresh();

        // Status tidak berubah dan stok listing tetap aman
        $this->assertEquals(OrderStatus::MENUNGGU_KONFIRMASI, $po->status);
        $this->assertEquals(1000.00, (float) $this->listing->stok_kg);
    }

    /**
     * AC 6: Seller dapat menolak PO dengan alasan penolakan wajib.
     */
    public function test_seller_dapat_menolak_po_dengan_alasan_wajib(): void
    {
        $po = PurchaseOrder::factory()->create([
            'status' => OrderStatus::DRAFT,
            'rfq_contracts_id_rfq_contract' => $this->agreedRfq->id_rfq_contract,
            'companies_id_seller' => $this->sellerCompany->id_company,
            'companies_id_buyer' => $this->buyerCompany->id_company,
        ]);
        OrderStateMachine::transition($po, OrderStatus::MENUNGGU_KONFIRMASI, $this->buyer);

        // Coba tolak tanpa alasan -> gagal validasi
        $responseEmpty = $this->actingAs($this->seller)->post(route('po.reject', $po), [
            'alasan_penolakan' => '',
        ]);
        $responseEmpty->assertSessionHasErrors('alasan_penolakan');

        // Tolak dengan alasan sah
        $response = $this->actingAs($this->seller)->post(route('po.reject', $po), [
            'alasan_penolakan' => 'Jadwal armada pengangkutan tidak cocok dengan tenggat yang diminta.',
        ]);
        $response->assertRedirect(route('po.show', $po));

        $po->refresh();
        $this->assertEquals(OrderStatus::DITOLAK, $po->status);

        $this->assertDatabaseHas('order_status_history', [
            'purchase_orders_id_purchase_order' => $po->id_purchase_order,
            'dari' => OrderStatus::MENUNGGU_KONFIRMASI->value,
            'ke' => OrderStatus::DITOLAK->value,
            'alasan' => 'Jadwal armada pengangkutan tidak cocok dengan tenggat yang diminta.',
            'users_id_user' => $this->seller->id_user,
        ]);
    }

    /**
     * AC 7: Buyer dapat membatalkan PO sebelum dikonfirmasi.
     */
    public function test_buyer_dapat_membatalkan_po_sebelum_dikonfirmasi(): void
    {
        $po = PurchaseOrder::factory()->menungguKonfirmasi()->create([
            'rfq_contracts_id_rfq_contract' => $this->agreedRfq->id_rfq_contract,
            'companies_id_seller' => $this->sellerCompany->id_company,
            'companies_id_buyer' => $this->buyerCompany->id_company,
        ]);

        $response = $this->actingAs($this->buyer)->post(route('po.cancel', $po), [
            'alasan' => 'Rencana produksi internal pabrik ditunda.',
        ]);
        $response->assertRedirect(route('po.show', $po));

        $po->refresh();
        $this->assertEquals(OrderStatus::DIBATALKAN, $po->status);

        $this->assertDatabaseHas('order_status_history', [
            'purchase_orders_id_purchase_order' => $po->id_purchase_order,
            'dari' => OrderStatus::MENUNGGU_KONFIRMASI->value,
            'ke' => OrderStatus::DIBATALKAN->value,
            'users_id_user' => $this->buyer->id_user,
        ]);
    }

    /**
     * AC 8: Akses terisolasi, pihak luar dilarang melihat atau mengubah PO (HTTP 403).
     */
    public function test_otorisasi_dan_isolasi_data_po_pihak_luar_ditolak(): void
    {
        $po = PurchaseOrder::factory()->menungguKonfirmasi()->create([
            'rfq_contracts_id_rfq_contract' => $this->agreedRfq->id_rfq_contract,
            'companies_id_seller' => $this->sellerCompany->id_company,
            'companies_id_buyer' => $this->buyerCompany->id_company,
        ]);

        // Pengguna luar mencoba melihat detail PO
        $responseView = $this->actingAs($this->otherUser)->get(route('po.show', $po));
        $responseView->assertForbidden();

        // Pengguna luar mencoba mengonfirmasi PO
        $responseConfirm = $this->actingAs($this->otherUser)->post(route('po.confirm', $po));
        $responseConfirm->assertForbidden();

        // Pengguna luar mencoba menolak PO
        $responseReject = $this->actingAs($this->otherUser)->post(route('po.reject', $po), [
            'alasan_penolakan' => 'Aksi ilegal dari pihak luar',
        ]);
        $responseReject->assertForbidden();
    }

    /**
     * UI & Pencarian: Filter No. PO dan nama material.
     */
    public function test_filter_pencarian_dapat_menemukan_no_po_dan_nama_material(): void
    {
        $po = PurchaseOrder::factory()->menungguKonfirmasi()->create([
            'rfq_contracts_id_rfq_contract' => $this->agreedRfq->id_rfq_contract,
            'companies_id_seller' => $this->sellerCompany->id_company,
            'companies_id_buyer' => $this->buyerCompany->id_company,
        ]);

        // Cari berdasarkan formatted code "PO-000X"
        $formatted = $po->formattedNumber();
        $responseCode = $this->actingAs($this->buyer)->get(route('po.index', ['q' => $formatted]));
        $responseCode->assertOk();
        $responseCode->assertSee($formatted);

        // Cari berdasarkan judul material
        $responseTitle = $this->actingAs($this->buyer)->get(route('po.index', ['q' => 'Perca Katun']));
        $responseTitle->assertOk();
        $responseTitle->assertSee($formatted);
    }

    /**
     * Hapus Draf PO: Buyer pemilik dapat menghapus PO berstatus DRAFT beserta riwayat awalnya.
     */
    public function test_buyer_dapat_menghapus_draf_po_dan_membuat_po_baru_dari_rfq(): void
    {
        $this->actingAs($this->buyer)->post(route('po.store'), [
            'rfq_contracts_id_rfq_contract' => $this->agreedRfq->id_rfq_contract,
            'action' => 'draft',
        ]);

        $po = PurchaseOrder::where('rfq_contracts_id_rfq_contract', $this->agreedRfq->id_rfq_contract)->firstOrFail();
        $poId = $po->id_purchase_order;

        $response = $this->actingAs($this->buyer)->delete(route('po.destroy', $po));
        $response->assertRedirect(route('po.index'));
        $response->assertSessionHas('status');

        $this->assertDatabaseMissing('purchase_orders', ['id_purchase_order' => $poId]);
        $this->assertDatabaseMissing('order_status_history', ['purchase_orders_id_purchase_order' => $poId]);

        // RFQ kembali tersedia untuk dibuatkan PO baru
        $this->actingAs($this->buyer)->post(route('po.store'), [
            'rfq_contracts_id_rfq_contract' => $this->agreedRfq->id_rfq_contract,
            'action' => 'draft',
        ])->assertRedirect();

        $this->assertDatabaseHas('purchase_orders', [
            'rfq_contracts_id_rfq_contract' => $this->agreedRfq->id_rfq_contract,
            'status' => OrderStatus::DRAFT->value,
        ]);
    }

    /**
     * Hapus Draf PO: PO non-draf atau pihak lain ditolak (HTTP 403).
     */
    public function test_tidak_dapat_menghapus_po_bukan_draf_atau_milik_pihak_lain(): void
    {
        $draftPo = PurchaseOrder::factory()->draft()->create([
            'rfq_contracts_id_rfq_contract' => $this->agreedRfq->id_rfq_contract,
            'companies_id_seller' => $this->sellerCompany->id_company,
            'companies_id_buyer' => $this->buyerCompany->id_company,
        ]);

        // Seller dan pihak luar dilarang menghapus draf milik Buyer
        $this->actingAs($this->seller)->delete(route('po.destroy', $draftPo))->assertForbidden();
        $this->actingAs($this->otherUser)->delete(route('po.destroy', $draftPo))->assertForbidden();

        // Kirim PO menjadi MENUNGGU_KONFIRMASI -> Buyer tidak lagi boleh menghapusnya
        $this->actingAs($this->buyer)->post(route('po.send', $draftPo));
        $this->actingAs($this->buyer)->delete(route('po.destroy', $draftPo))->assertForbidden();

        $this->assertDatabaseHas('purchase_orders', ['id_purchase_order' => $draftPo->id_purchase_order]);
    }

    /**
     * Pembatalan sebelum inspeksi: PO berstatus DIKONFIRMASI dapat dibatalkan dan stok listing dikembalikan.
     */
    public function test_pembatalan_po_dikonfirmasi_sebelum_inspeksi_mengembalikan_stok(): void
    {
        $this->actingAs($this->buyer)->post(route('po.store'), [
            'rfq_contracts_id_rfq_contract' => $this->agreedRfq->id_rfq_contract,
            'action' => 'send',
        ]);

        $po = PurchaseOrder::where('rfq_contracts_id_rfq_contract', $this->agreedRfq->id_rfq_contract)->firstOrFail();

        $stokAwal = (float) $this->listing->stok_kg; // 10000.00
        $this->actingAs($this->seller)->post(route('po.confirm', $po));

        $this->listing->refresh();
        $this->assertEquals($stokAwal - 2000.00, (float) $this->listing->stok_kg);

        // Buyer membatalkan PO sebelum inspeksi dimulai
        $response = $this->actingAs($this->buyer)->post(route('po.cancel', $po), [
            'alasan' => 'Perubahan jadwal penerimaan bahan baku',
        ]);
        $response->assertRedirect(route('po.show', $po));

        $po->refresh();
        $this->listing->refresh();

        $this->assertEquals(OrderStatus::DIBATALKAN, $po->status);
        $this->assertEquals($stokAwal, (float) $this->listing->stok_kg);

        $this->assertDatabaseHas('order_status_history', [
            'purchase_orders_id_purchase_order' => $po->id_purchase_order,
            'dari' => OrderStatus::DIKONFIRMASI->value,
            'ke' => OrderStatus::DIBATALKAN->value,
            'users_id_user' => $this->buyer->id_user,
        ]);
    }

    /**
     * Pembatalan ditolak jika inspeksi sudah dimulai (status INSPEKSI atau sudah ada penugasan inspeksi aktif).
     */
    public function test_tidak_dapat_membatalkan_po_setelah_inspeksi_dimulai(): void
    {
        $po = PurchaseOrder::factory()->dikonfirmasi()->create([
            'volume_kg' => '2000.00',
            'rfq_contracts_id_rfq_contract' => $this->agreedRfq->id_rfq_contract,
            'companies_id_seller' => $this->sellerCompany->id_company,
            'companies_id_buyer' => $this->buyerCompany->id_company,
        ]);

        $inspector = User::factory()->inspector()->create();
        Inspection::create([
            'mode_verifikasi' => Inspection::MODE_DESK,
            'jadwal' => now()->addDay(),
            'status' => Inspection::STATUS_DITUGASKAN,
            'purchase_orders_id_purchase_order' => $po->id_purchase_order,
            'users_id_user' => $inspector->id_user,
        ]);

        OrderStateMachine::transition($po, OrderStatus::INSPEKSI, $inspector, 'Inspeksi dimulai');

        $response = $this->actingAs($this->buyer)->post(route('po.cancel', $po), [
            'alasan' => 'Terlambat membatalkan',
        ]);
        $response->assertSessionHasErrors('status');

        $po->refresh();
        $this->assertEquals(OrderStatus::INSPEKSI, $po->status);
    }

    /**
     * Batas konfirmasi 48 jam dan dukungan perusahaan KEDUANYA (activeRole).
     */
    public function test_batas_konfirmasi_48_jam_dan_active_role_perusahaan_keduanya(): void
    {
        $hybridCompany = Company::factory()->create(['tipe' => Company::TYPE_BOTH]);
        $hybridUser = User::factory()->seller($hybridCompany)->create(['role' => 'SELLER']);

        $hybridListing = Listing::factory()->create([
            'companies_id_company' => $hybridCompany->id_company,
            'categories_id_categories' => $this->category->id_categories,
            'status' => 'PUBLISHED',
            'volume_kg' => 5000.00,
            'stok_kg' => 5000.00,
            'harga_per_kg' => 3000.00,
        ]);

        $rfq = RfqContract::create([
            'volume_kg_disepakati' => 1000.00,
            'harga_disepakati' => 3000.00,
            'tenggat' => now()->addDays(3),
            'status' => RfqStatus::DISEPAKATI,
            'listings_id_listings' => $hybridListing->id_listings,
            'companies_id_company' => $this->buyerCompany->id_company,
        ]);

        $this->actingAs($this->buyer)->post(route('po.store'), [
            'rfq_contracts_id_rfq_contract' => $rfq->id_rfq_contract,
            'action' => 'send',
        ])->assertRedirect();

        $po = PurchaseOrder::where('rfq_contracts_id_rfq_contract', $rfq->id_rfq_contract)->firstOrFail();
        $deadline = $po->confirmationDeadline();
        $this->assertNotNull($deadline);

        $expectedDeadlineText = Format::datetime($deadline);
        $this->actingAs($this->buyer)->get(route('po.index'))
            ->assertOk()
            ->assertSee($expectedDeadlineText);
        $this->actingAs($this->buyer)->get(route('po.show', $po))
            ->assertOk()
            ->assertSee($expectedDeadlineText);

        // Saat hybridUser berganti active_role ke BUYER, aksi konfirmasi PO sebagai Seller ditolak
        $this->actingAs($hybridUser)
            ->withSession(['active_role' => 'BUYER'])
            ->post(route('po.confirm', $po))
            ->assertForbidden();

        // Saat active_role kembali ke SELLER, konfirmasi berhasil
        $this->actingAs($hybridUser)
            ->withSession(['active_role' => 'SELLER'])
            ->post(route('po.confirm', $po))
            ->assertRedirect(route('po.show', $po));

        $po->refresh();
        $this->assertEquals(OrderStatus::DIKONFIRMASI, $po->status);
    }

    #[DataProvider('sellerResponseCases')]
    public function test_tenggat_48_jam_berlaku_pada_aksi_seller(string $action, int $hours, OrderStatus $expectedStatus): void
    {
        $po = $this->sendPurchaseOrder();
        $historyBefore = $po->statusHistory()->count();
        $stockBefore = (float) $this->listing->stok_kg;
        $this->travel($hours)->hours();

        $response = $this->actingAs($this->seller)->post(route('po.'.$action, $po), [
            'alasan_penolakan' => 'Material tidak tersedia.',
        ]);

        if ($hours > 48) {
            $response->assertSessionHasErrors('status');
            $this->get(route('po.show', $po))
                ->assertOk()
                ->assertSee('Seller tidak dapat mengonfirmasi atau menolak PO ini.')
                ->assertDontSee(route('po.confirm', $po))
                ->assertDontSee(route('po.reject', $po));
        } else {
            $response->assertRedirect(route('po.show', $po));
        }

        $this->assertSame($expectedStatus, $po->refresh()->status);
        $this->assertSame($stockBefore - ($expectedStatus === OrderStatus::DIKONFIRMASI ? 2000.0 : 0.0), (float) $this->listing->refresh()->stok_kg);
        $this->assertSame($historyBefore + ($hours > 48 ? 0 : 1), $po->statusHistory()->count());
    }

    public static function sellerResponseCases(): array
    {
        return [
            'konfirmasi sebelum tenggat' => ['confirm', 47, OrderStatus::DIKONFIRMASI],
            'tolak sebelum tenggat' => ['reject', 47, OrderStatus::DITOLAK],
            'konfirmasi lewat tenggat' => ['confirm', 49, OrderStatus::MENUNGGU_KONFIRMASI],
            'tolak lewat tenggat' => ['reject', 49, OrderStatus::MENUNGGU_KONFIRMASI],
        ];
    }

    #[DataProvider('missingSentTimeCases')]
    public function test_respons_seller_ditolak_jika_waktu_kirim_belum_tercatat(bool $hasHistory): void
    {
        $po = $this->sendPurchaseOrder();
        $sentHistory = $po->statusHistory()->where('ke', OrderStatus::MENUNGGU_KONFIRMASI->value);

        if ($hasHistory) {
            $sentHistory->update(['waktu' => null]);
        } else {
            $sentHistory->delete();
        }

        $historyBefore = $po->statusHistory()->get()->toArray();
        $stockBefore = $this->listing->refresh()->stok_kg;
        $message = 'Waktu pengiriman PO belum tercatat. Hubungi admin untuk verifikasi.';

        $this->actingAs($this->seller)->get(route('po.show', $po))
            ->assertOk()
            ->assertSee($message)
            ->assertDontSee(route('po.confirm', $po))
            ->assertDontSee(route('po.reject', $po));

        foreach (['confirm', 'reject'] as $action) {
            $this->post(route('po.'.$action, $po), ['alasan_penolakan' => 'Material tidak tersedia.'])
                ->assertSessionHasErrors(['status' => $message]);

            $this->assertSame(OrderStatus::MENUNGGU_KONFIRMASI, $po->refresh()->status);
            $this->assertSame($stockBefore, $this->listing->refresh()->stok_kg);
            $this->assertSame($historyBefore, $po->statusHistory()->get()->toArray());
        }
    }

    public static function missingSentTimeCases(): array
    {
        return [
            'timestamp kosong' => [true],
            'riwayat pengiriman tidak ada' => [false],
        ];
    }

    public function test_konfirmasi_dengan_salinan_lama_tidak_menghidupkan_kembali_po(): void
    {
        $stalePo = $this->sendPurchaseOrder();
        $currentPo = $stalePo->fresh();
        $poService = app(PoService::class);
        $stockBefore = (float) $this->listing->stok_kg;

        $confirmedPo = $poService->confirmPo($currentPo, $this->seller);
        $this->assertSame($stockBefore - 2000.0, (float) $this->listing->refresh()->stok_kg);
        $poService->cancelPo($confirmedPo, $this->buyer);
        $this->assertSame(OrderStatus::MENUNGGU_KONFIRMASI, $stalePo->status);
        $historyBefore = $stalePo->statusHistory()->count();

        try {
            $poService->confirmPo($stalePo, $this->seller);
            $this->fail('Konfirmasi terhadap PO yang sudah dibatalkan harus ditolak.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $this->assertSame(OrderStatus::DIBATALKAN, $stalePo->refresh()->status);
        $this->assertSame($stockBefore, (float) $this->listing->refresh()->stok_kg);
        $this->assertSame($historyBefore, $stalePo->statusHistory()->count());
        $this->assertSame(1, $stalePo->statusHistory()->where('ke', OrderStatus::DIKONFIRMASI->value)->count());
    }

    private function sendPurchaseOrder(): PurchaseOrder
    {
        $this->actingAs($this->buyer)->post(route('po.store'), [
            'rfq_contracts_id_rfq_contract' => $this->agreedRfq->id_rfq_contract,
            'action' => 'send',
        ])->assertRedirect();

        return PurchaseOrder::where('rfq_contracts_id_rfq_contract', $this->agreedRfq->id_rfq_contract)->firstOrFail();
    }
}
