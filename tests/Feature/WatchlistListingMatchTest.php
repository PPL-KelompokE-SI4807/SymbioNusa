<?php

namespace Tests\Feature;

use App\Models\Listing;
use App\Models\User;
use App\Models\Watchlist;
use App\Services\Watchlist\MatchWatchlists;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-20')]
class WatchlistListingMatchTest extends TestCase
{
    use DatabaseTransactions;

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
