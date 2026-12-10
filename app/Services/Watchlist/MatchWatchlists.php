<?php

namespace App\Services\Watchlist;

use App\Models\Listing;
use App\Models\Watchlist;
use App\Services\Notification\NotificationService;
use Illuminate\Support\Facades\DB;

class MatchWatchlists
{
    public const LISTING_MATCH = 'watchlist.listing_cocok';

    public function __construct(private readonly NotificationService $notifications) {}

    public function forPublishedListing(Listing $listing): void
    {
        if (! $listing->isPublished()) {
            return;
        }

        DB::transaction(function () use ($listing) {
            $notified = [];
            $watchlists = Watchlist::query()
                ->where('aktif', true)
                ->whereHas('user', fn ($query) => $query->whereIn('role', ['BUYER', 'SELLER']))
                ->lazyById(500, 'id_watchlist');

            foreach ($watchlists as $watchlist) {
                $userId = (int) $watchlist->users_id_user;
                if (isset($notified[$userId]) || ! $this->matchesListing($watchlist->kriteria ?? [], $listing)) {
                    continue;
                }

                $this->notifications->send($userId, self::LISTING_MATCH, [
                    'id_listings' => $listing->id_listings,
                    'judul' => $listing->judul,
                    'lokasi' => $listing->lokasi,
                ]);
                $notified[$userId] = true;
            }
        });
    }

    /** @param array<string, mixed> $criteria */
    private function matchesListing(array $criteria, Listing $listing): bool
    {
        $category = $criteria['kategori'] ?? null;
        $region = trim($criteria['wilayah'] ?? '');

        return ($category === null || (int) $category === $listing->categories_id_categories)
            && ($region === '' || mb_stripos($listing->lokasi ?? '', $region) !== false)
            && $this->inRange($listing->volume_kg, $criteria['volume_min'] ?? null, $criteria['volume_max'] ?? null)
            && $this->inRange($listing->harga_per_kg, $criteria['harga_min'] ?? null, $criteria['harga_max'] ?? null);
    }

    private function inRange(string|float|int $value, string|float|int|null $min, string|float|int|null $max): bool
    {
        return ($min === null || $value >= $min) && ($max === null || $value <= $max);
    }
}
