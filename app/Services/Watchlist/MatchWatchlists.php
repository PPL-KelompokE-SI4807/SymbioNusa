<?php

namespace App\Services\Watchlist;

use App\Enums\DemandRequestStatus;
use App\Models\DemandRequest;
use App\Models\Listing;
use App\Models\Watchlist;
use App\Services\Notification\NotificationService;
use Illuminate\Support\Facades\DB;

class MatchWatchlists
{
    public const LISTING_MATCH = 'watchlist.listing_cocok';

    public const DEMAND_MATCH = 'watchlist.kebutuhan_cocok';

    public function __construct(private readonly NotificationService $notifications) {}

    public function forPublishedListing(Listing $listing): void
    {
        if (! $listing->isPublished()) {
            return;
        }

        $this->notifyMatches(
            categoryId: $listing->categories_id_categories,
            publisherCompanyId: $listing->companies_id_company,
            location: $listing->lokasi,
            volume: $listing->volume_kg,
            price: $listing->harga_per_kg,
            type: self::LISTING_MATCH,
            payload: [
                'id_listings' => $listing->id_listings,
                'judul' => $listing->judul,
                'lokasi' => $listing->lokasi,
            ],
        );
    }

    public function forPublishedDemand(DemandRequest $demand): void
    {
        if ($demand->status !== DemandRequestStatus::TERBUKA || $demand->isExpired()) {
            return;
        }

        $this->notifyMatches(
            categoryId: $demand->categories_id_categories,
            publisherCompanyId: $demand->companies_id_company,
            location: $demand->company?->alamat,
            volume: $demand->volume_kg,
            price: $demand->harga_maks,
            type: self::DEMAND_MATCH,
            payload: [
                'id_demand_request' => $demand->id_demand_request,
                'kategori' => $demand->category?->nama,
                'volume_kg' => $demand->volume_kg,
            ],
        );
    }

    /** @param array<string, mixed> $payload */
    private function notifyMatches(
        int $categoryId,
        int $publisherCompanyId,
        ?string $location,
        string|float|int $volume,
        string|float|int|null $price,
        string $type,
        array $payload,
    ): void {
        DB::transaction(function () use ($categoryId, $publisherCompanyId, $location, $volume, $price, $type, $payload) {
            $notified = [];
            $watchlists = Watchlist::query()
                ->where('aktif', true)
                ->whereHas('user', fn ($query) => $query
                    ->whereIn('role', ['BUYER', 'SELLER'])
                    ->where('status', 'AKTIF')
                    ->where('id_company', '<>', $publisherCompanyId))
                ->lazyById(500, 'id_watchlist');

            foreach ($watchlists as $watchlist) {
                $userId = (int) $watchlist->users_id_user;
                if (isset($notified[$userId]) || ! $this->matches($watchlist->kriteria ?? [], $categoryId, $location, $volume, $price)) {
                    continue;
                }

                $this->notifications->send($userId, $type, $payload);
                $notified[$userId] = true;
            }
        });
    }

    /** @param array<string, mixed> $criteria */
    private function matches(
        array $criteria,
        int $categoryId,
        ?string $location,
        string|float|int $volume,
        string|float|int|null $price,
    ): bool {
        $category = $criteria['kategori'] ?? null;
        $region = trim($criteria['wilayah'] ?? '');

        return ($category === null || (int) $category === $categoryId)
            && ($region === '' || mb_stripos($location ?? '', $region) !== false)
            && $this->inRange($volume, $criteria['volume_min'] ?? null, $criteria['volume_max'] ?? null)
            && $this->inRange($price, $criteria['harga_min'] ?? null, $criteria['harga_max'] ?? null);
    }

    private function inRange(
        string|float|int|null $value,
        string|float|int|null $min,
        string|float|int|null $max,
    ): bool {
        if ($value === null) {
            return $min === null && $max === null;
        }

        return ($min === null || $value >= $min) && ($max === null || $value <= $max);
    }
}
