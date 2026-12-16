<?php

namespace Tests\Browser\Concerns;

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Company;
use App\Models\DocumentVerification;
use App\Models\Listing;
use App\Models\PurchaseOrder;
use App\Models\RfqContract;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Dusk\Browser;
use Tests\Browser\Pages\LoginPage;

/**
 * Helper fixture Eloquent murni untuk tes browser PBI-11, PBI-12, dan PBI-13.
 */
trait BuildsFulfillmentFixtures
{
    /**
     * Buat aktor uji beremail @example.test dengan sandi acak saat runtime.
     *
     * @return array{user: User, password: string}
     */
    protected function makeActor(string $role, ?Company $company = null): array
    {
        $password = Str::random(24);
        if ($company === null) {
            $company = match ($role) {
                'SELLER' => Company::factory()->seller()->create(),
                'BUYER' => Company::factory()->buyer()->create(),
                default => null,
            };
        }

        $attributes = [
            'nama' => ucfirst(strtolower($role)).' Uji '.Str::upper(Str::random(5)),
            'email' => Str::lower(Str::random(10)).'@example.test',
            'role' => $role,
            'password_hash' => Hash::make($password),
            'status' => 'AKTIF',
        ];

        $user = match ($role) {
            'SELLER' => User::factory()->seller($company)->create($attributes),
            'BUYER' => User::factory()->buyer($company)->create($attributes),
            'ADMIN' => User::factory()->admin()->create($attributes),
            default => User::factory()->create($attributes),
        };

        return ['user' => $user, 'password' => $password];
    }

    /**
     * Masuk melalui form /login setelah menghapus sesi sebelumnya.
     *
     * @param  array{user: User, password: string}  $actor
     */
    protected function signInActor(Browser $browser, array $actor): void
    {
        $browser->driver->manage()->deleteAllCookies();
        $browser->visit(new LoginPage)->signIn($actor['user']->email, $actor['password']);
    }

    /**
     * Buat PO standar 1.000 kg x Rp2.000 (±5%, air maks 12% + 2 poin) beserta verifikasi dokumen non-B3.
     *
     * @param  array<string, mixed>  $poOverrides
     * @param  array<string, mixed>  $categoryOverrides
     */
    protected function makeOrderWithVerification(
        Company $sellerCompany,
        Company $buyerCompany,
        array $poOverrides = [],
        string $docStatus = DocumentVerification::STATUS_SETUJU,
        array $categoryOverrides = [],
        float $listingStockKg = 1500.00,
    ): PurchaseOrder {
        $category = Category::factory()->create(array_merge([
            'toleransi_susut_persen' => '5.00',
            'kadar_air_maks_persen' => '12.00',
            'toleransi_kadar_air_poin' => '2.00',
        ], $categoryOverrides));

        $listing = Listing::factory()->create([
            'companies_id_company' => $sellerCompany->id_company,
            'categories_id_categories' => $category->id_categories,
            'judul' => 'Scrap Uji '.Str::upper(Str::random(5)),
            'volume_kg' => max(1500.00, $listingStockKg),
            'stok_kg' => $listingStockKg,
            'harga_per_kg' => '2000.00',
        ]);

        $volume = (float) ($poOverrides['volume_kg'] ?? 1000.00);
        $harga = (float) ($poOverrides['harga_per_kg'] ?? 2000.00);

        $contract = RfqContract::factory()->disepakati($volume, $harga)->create([
            'listings_id_listings' => $listing->id_listings,
            'companies_id_company' => $buyerCompany->id_company,
        ]);

        $order = PurchaseOrder::factory()->create(array_merge([
            'volume_kg' => number_format($volume, 2, '.', ''),
            'harga_per_kg' => number_format($harga, 2, '.', ''),
            'toleransi_persen' => '5.00',
            'kadar_air_maks_persen' => '12.00',
            'toleransi_kadar_air_poin' => '2.00',
            'status' => OrderStatus::DIBAYAR,
            'rfq_contracts_id_rfq_contract' => $contract->id_rfq_contract,
            'companies_id_seller' => $sellerCompany->id_company,
            'companies_id_buyer' => $buyerCompany->id_company,
        ], $poOverrides));

        $inspector = User::factory()->inspector()->create([
            'email' => Str::lower(Str::random(10)).'@example.test',
        ]);

        DocumentVerification::factory()->create([
            'purchase_orders_id_purchase_order' => $order->id_purchase_order,
            'users_id_user' => $inspector->id_user,
            'status' => $docStatus,
            'alasan' => $docStatus === DocumentVerification::STATUS_DITOLAK ? 'Dokumen kedaluwarsa.' : null,
        ]);

        return $order;
    }

    /**
     * Buat berkas PDF sintetis satu halaman sementara untuk unggah lampiran Dusk.
     */
    protected function makeTempPdf(string $name = 'sampel.pdf'): string
    {
        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.Str::random(6).'_'.$name;
        $content = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n"
            ."2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n"
            ."3 0 obj<</Type/Page/MediaBox[0 0 200 200]/Parent 2 0 R>>endobj\n"
            ."xref\n0 4\n0000000000 65535 f \n"
            ."trailer<</Size 4/Root 1 0 R>>\nstartxref\n0\n%%EOF\n";

        file_put_contents($path, $content);

        return $path;
    }
}
