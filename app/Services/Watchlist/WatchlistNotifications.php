<?php

namespace App\Services\Watchlist;

use App\Models\DemandRequest;
use App\Models\Listing;
use App\Models\User;
use App\Support\Format;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use stdClass;

class WatchlistNotifications
{
    /**
     * @return array{unreadCount: int, recentMatchCount: int, alerts: list<array{id: int, title: string, time: ?Carbon, unread: bool, canOpen: bool}>}
     */
    public function summary(User $user): array
    {
        $notifications = $this->forUser($user);
        $recent = (clone $notifications)->orderByDesc('created_at')->orderByDesc('id_notification')->limit(5)->get();
        $alerts = [];

        foreach ($recent as $notification) {
            $payload = $this->payload($notification);
            $title = match ($notification->jenis) {
                MatchWatchlists::LISTING_MATCH => 'Listing baru cocok: '.($payload['judul'] ?? 'Listing material')
                    .(empty($payload['lokasi']) ? '' : ' ('.$payload['lokasi'].')'),
                MatchWatchlists::DEMAND_MATCH => 'Kebutuhan baru cocok: '.($payload['kategori'] ?? 'Kebutuhan material')
                    .(isset($payload['volume_kg']) ? ' · '.Format::kg($payload['volume_kg']) : ''),
                default => null,
            };
            if ($title === null) {
                continue;
            }

            $alerts[] = [
                'id' => (int) $notification->id_notification,
                'title' => $title,
                'time' => $notification->created_at === null ? null : Carbon::parse($notification->created_at),
                'unread' => $notification->read_at === null,
                'canOpen' => $this->target($user, $notification->jenis, $payload) !== null,
            ];
        }

        return [
            'unreadCount' => (clone $notifications)->whereNull('read_at')->count(),
            'recentMatchCount' => (clone $notifications)->where('created_at', '>=', now()->subDays(7))->count(),
            'alerts' => $alerts,
        ];
    }

    public function read(User $user, int $id): ?string
    {
        $query = $this->forUser($user)->where('id_notification', $id);
        $notification = $query->first();
        abort_if($notification === null, 404);

        $query->whereNull('read_at')->update(['read_at' => now()]);

        return $this->target($user, $notification->jenis, $this->payload($notification));
    }

    private function forUser(User $user): Builder
    {
        return DB::table('notifications')
            ->where('users_id_user', $user->id_user)
            ->whereIn('jenis', [MatchWatchlists::LISTING_MATCH, MatchWatchlists::DEMAND_MATCH]);
    }

    /** @return array<string, mixed> */
    private function payload(stdClass $notification): array
    {
        $payload = json_decode($notification->payload ?? '', true);

        return is_array($payload) ? $payload : [];
    }

    /** @param array<string, mixed> $payload */
    private function target(User $user, string $type, array $payload): ?string
    {
        if ($type === MatchWatchlists::LISTING_MATCH) {
            $listing = Listing::query()->with('company')->find($payload['id_listings'] ?? 0);

            return $listing?->isPublished() && $listing->company?->isVerified()
                ? route('catalog.show', $listing)
                : null;
        }

        $demand = DemandRequest::query()->open()->find($payload['id_demand_request'] ?? 0);

        return $demand && Gate::forUser($user)->allows('view', $demand)
            ? route('seller.demands.show', $demand)
            : null;
    }
}
