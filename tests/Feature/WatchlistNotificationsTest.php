<?php

namespace Tests\Feature;

use App\Models\DemandRequest;
use App\Models\Listing;
use App\Models\User;
use App\Services\Notification\NotificationService;
use App\Services\Watchlist\MatchWatchlists;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-20')]
class WatchlistNotificationsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_panel_displays_owned_match_notifications_and_their_read_status(): void
    {
        $seller = User::factory()->seller()->create();
        $otherSeller = User::factory()->seller()->create();
        $service = app(NotificationService::class);
        $older = $service->send($seller->id_user, MatchWatchlists::LISTING_MATCH, ['judul' => 'Ampas kopi Bandung']);
        DB::table('notifications')->where('id_notification', $older)->update([
            'created_at' => now()->subDays(8),
            'read_at' => now()->subDays(7),
        ]);
        $service->send($seller->id_user, MatchWatchlists::DEMAND_MATCH, ['kategori' => 'Serbuk kayu']);
        $service->send($seller->id_user, 'invoice.diterbitkan', ['judul' => 'Tagihan']);
        $service->send($otherSeller->id_user, MatchWatchlists::LISTING_MATCH, ['judul' => 'Notifikasi privat']);

        $this->actingAs($seller)->get(route('watchlists.index'))
            ->assertOk()
            ->assertSee('Notifikasi Terbaru')
            ->assertSee('Notifikasi belum dibaca')
            ->assertSee('Cocok 7 hari terakhir')
            ->assertSeeInOrder(['Serbuk kayu', 'Baru', 'Ampas kopi Bandung', 'Dibaca'])
            ->assertDontSee('Tagihan')
            ->assertDontSee('Notifikasi privat')
            ->assertViewHas('unreadCount', 1)
            ->assertViewHas('recentMatchCount', 1);
    }

    public function test_view_action_opens_the_target_and_marks_the_alert_as_read_once(): void
    {
        $seller = User::factory()->seller()->create();
        $listing = Listing::factory()->create();
        $demand = DemandRequest::factory()->create();
        $service = app(NotificationService::class);
        $listingAlert = $service->send($seller->id_user, MatchWatchlists::LISTING_MATCH, ['id_listings' => $listing->id_listings]);
        $demandAlert = $service->send($seller->id_user, MatchWatchlists::DEMAND_MATCH, ['id_demand_request' => $demand->id_demand_request]);

        $this->actingAs($seller)->get(route('watchlists.index'))->assertOk()->assertSee('Lihat');
        $this->post(route('watchlists.notifications.read', $listingAlert))
            ->assertRedirectToRoute('catalog.show', $listing);
        $this->post(route('watchlists.notifications.read', $demandAlert))
            ->assertRedirectToRoute('seller.demands.show', $demand);

        $query = DB::table('notifications')->where('id_notification', $listingAlert);
        $firstRead = $query->value('read_at');
        $this->assertNotNull($firstRead);
        $this->assertNotNull(DB::table('notifications')->where('id_notification', $demandAlert)->value('read_at'));

        $this->travel(1)->minutes();
        $this->post(route('watchlists.notifications.read', $listingAlert))
            ->assertRedirectToRoute('catalog.show', $listing);
        $this->assertSame($firstRead, $query->value('read_at'));
    }

    public function test_other_users_and_unrelated_alerts_cannot_be_marked_read_through_the_panel(): void
    {
        $owner = User::factory()->seller()->create();
        $otherUser = User::factory()->seller()->create();
        $service = app(NotificationService::class);
        $private = $service->send($owner->id_user, MatchWatchlists::DEMAND_MATCH, []);
        $invoice = $service->send($otherUser->id_user, 'invoice.diterbitkan', []);

        $this->actingAs($otherUser)->post(route('watchlists.notifications.read', $private))->assertNotFound();
        $this->post(route('watchlists.notifications.read', $invoice))->assertNotFound();

        $this->assertSame(2, DB::table('notifications')->whereIn('id_notification', [$private, $invoice])->whereNull('read_at')->count());
    }

    public function test_buyer_can_mark_alert_read_without_access_to_another_companys_demand(): void
    {
        $buyer = User::factory()->buyer()->create();
        $demand = DemandRequest::factory()->create();
        $alert = app(NotificationService::class)->send($buyer->id_user, MatchWatchlists::DEMAND_MATCH, [
            'id_demand_request' => $demand->id_demand_request,
        ]);

        $this->actingAs($buyer)->get(route('watchlists.index'))
            ->assertOk()->assertSee('Tandai dibaca')->assertDontSee('>Lihat</button>', false);
        $this->post(route('watchlists.notifications.read', $alert))->assertRedirectToRoute('watchlists.index');
        $this->assertNotNull(DB::table('notifications')->where('id_notification', $alert)->value('read_at'));
    }
}
