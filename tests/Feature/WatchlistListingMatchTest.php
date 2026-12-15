<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Listing;
use App\Models\User;
use App\Models\Watchlist;
use App\Services\Watchlist\MatchWatchlists;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-20')]
class WatchlistListingMatchTest extends TestCase
{
    use DatabaseTransactions;

    public function test_direct_listing_publication_notifies_only_active_external_users_once(): void
    {
        Storage::fake('public');
        $seller = User::factory()->seller()->create();
        $buyer = User::factory()->buyer()->create();
        $category = Category::factory()->create(['spec_schema' => null, 'wajib_sertifikat_lab' => false]);
        Watchlist::factory()->for($buyer, 'user')->count(2)->create([
            'kriteria' => ['kategori' => $category->id_categories],
        ]);

        $inactiveBuyer = User::factory()->buyer()->create(['status' => 'NONAKTIF']);
        $sameCompanySeller = User::factory()->seller($seller->company)->create();
        foreach ([$inactiveBuyer, $sameCompanySeller] as $excluded) {
            Watchlist::factory()->for($excluded, 'user')->create([
                'kriteria' => ['kategori' => $category->id_categories],
            ]);
        }

        $this->actingAs($seller)->post(route('seller.listings.store'), [
            'judul' => 'Ampas kopi siap dikirim',
            'categories_id_categories' => $category->id_categories,
            'volume_kg' => 5000,
            'harga_per_kg' => 700,
            'lokasi' => 'Bandung, Jawa Barat',
            'status' => 'PUBLISHED',
            'surat_non_b3' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
        ])->assertRedirectToRoute('seller.listings.index')->assertSessionHasNoErrors();

        $listing = Listing::query()->where('companies_id_company', $seller->id_company)->sole();
        $this->assertTrue($listing->isPublished());
        $notification = DB::table('notifications')->where('jenis', MatchWatchlists::LISTING_MATCH)
            ->where('users_id_user', $buyer->id_user)->sole();
        $this->assertSame($listing->id_listings, json_decode($notification->payload, true)['id_listings']);
        $this->assertNull($notification->read_at);
        foreach ([$inactiveBuyer, $sameCompanySeller] as $excluded) {
            $this->assertDatabaseMissing('notifications', [
                'jenis' => MatchWatchlists::LISTING_MATCH,
                'users_id_user' => $excluded->id_user,
            ]);
        }
    }

    public function test_only_publication_of_a_draft_notifies_the_matching_buyer(): void
    {
        Storage::fake('public');
        $seller = User::factory()->seller()->create();
        $buyer = User::factory()->buyer()->create();
        $category = Category::factory()->create(['spec_schema' => null, 'wajib_sertifikat_lab' => false]);
        Watchlist::factory()->for($buyer, 'user')->create(['kriteria' => ['wilayah' => 'Jawa Barat']]);
        $notifications = DB::table('notifications')->where('jenis', MatchWatchlists::LISTING_MATCH)
            ->where('users_id_user', $buyer->id_user);
        $payload = [
            'judul' => 'Ampas tahu untuk dijual',
            'categories_id_categories' => $category->id_categories,
            'volume_kg' => 5000,
            'harga_per_kg' => 700,
            'lokasi' => 'Bandung, Jawa Barat',
        ];

        $this->actingAs($seller)->post(route('seller.listings.store'), $payload + ['status' => 'DRAF'])
            ->assertRedirectToRoute('seller.listings.index')->assertSessionHasNoErrors();

        $listing = Listing::query()->where('companies_id_company', $seller->id_company)->sole();
        $this->assertSame('DRAF', $listing->status);
        $this->assertSame(0, $notifications->count());

        $published = $payload + ['stok_kg' => 5000, 'status' => 'PUBLISHED'];
        $this->put(route('seller.listings.update', $listing), $published)
            ->assertSessionHasErrors('surat_non_b3');
        $this->assertSame('DRAF', $listing->refresh()->status);
        $this->assertSame(0, $notifications->count());

        $this->put(route('seller.listings.update', $listing), $published + [
            'surat_non_b3' => UploadedFile::fake()->create('surat.pdf', 100, 'application/pdf'),
        ])->assertRedirectToRoute('seller.listings.index')->assertSessionHasNoErrors();
        $this->assertTrue($listing->refresh()->isPublished());
        $notification = $notifications->sole();
        $this->assertSame($listing->id_listings, json_decode($notification->payload, true)['id_listings']);

        $this->put(route('seller.listings.update', $listing), array_replace($published, ['harga_per_kg' => 800]))
            ->assertRedirectToRoute('seller.listings.index')->assertSessionHasNoErrors();
        $this->assertSame(1, $notifications->count());
    }

    public function test_matching_listing_notifies_each_user_once_even_when_multiple_watchlists_match(): void
    {
        $listing = Listing::factory()->create([
            'lokasi' => 'Bandung, Jawa Barat',
            'volume_kg' => 5000,
            'harga_per_kg' => 700,
        ]);
        $buyer = User::factory()->buyer()->create();
        $seller = User::factory()->seller()->create();
        Watchlist::factory()->for($buyer, 'user')->create([
            'kriteria' => [
                'kategori' => $listing->categories_id_categories,
                'wilayah' => 'jawa barat',
                'volume_min' => '5000.00',
                'volume_max' => '5000.00',
                'harga_min' => '0',
                'harga_max' => '700.00',
            ],
        ]);
        Watchlist::factory()->for($buyer, 'user')->create(['kriteria' => null]);
        Watchlist::factory()->for($seller, 'user')->create(['kriteria' => ['harga_min' => '700']]);

        app(MatchWatchlists::class)->forPublishedListing($listing);

        foreach ([$buyer, $seller] as $user) {
            $notification = DB::table('notifications')
                ->where('users_id_user', $user->id_user)
                ->where('jenis', MatchWatchlists::LISTING_MATCH)
                ->sole();

            $this->assertNull($notification->read_at);
            $this->assertSame($listing->id_listings, json_decode($notification->payload, true)['id_listings']);
        }
    }

    public function test_listing_does_not_notify_inactive_or_nonmatching_watchlists(): void
    {
        $listing = Listing::factory()->create(['volume_kg' => 5000, 'harga_per_kg' => 700]);
        $criteria = [
            ['kategori' => $listing->categories_id_categories + 1],
            ['wilayah' => 'Papua'],
            ['volume_min' => '5000.01'],
            ['volume_max' => '4999.99'],
            ['harga_min' => '700.01'],
            ['harga_max' => '699.99'],
        ];

        $watchlists = collect($criteria)->map(fn (array $criteria) => Watchlist::factory()->create(['kriteria' => $criteria]));
        $watchlists->push(Watchlist::factory()->create(['aktif' => false, 'kriteria' => null]));
        $watchlists->push(Watchlist::factory()->for(User::factory()->admin(), 'user')->create(['kriteria' => null]));

        app(MatchWatchlists::class)->forPublishedListing($listing);

        foreach ($watchlists as $watchlist) {
            $this->assertDatabaseMissing('notifications', [
                'users_id_user' => $watchlist->users_id_user,
                'jenis' => MatchWatchlists::LISTING_MATCH,
            ]);
        }
    }

    public function test_unpublished_listing_does_not_notify_an_active_watchlist(): void
    {
        $listing = Listing::factory()->draf()->create();
        $watchlist = Watchlist::factory()->create(['kriteria' => null]);

        app(MatchWatchlists::class)->forPublishedListing($listing);

        $this->assertDatabaseMissing('notifications', [
            'users_id_user' => $watchlist->users_id_user,
            'jenis' => MatchWatchlists::LISTING_MATCH,
        ]);
    }
}
