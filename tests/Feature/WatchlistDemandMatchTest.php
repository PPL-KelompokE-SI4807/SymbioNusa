<?php

namespace Tests\Feature;

use App\Enums\DemandRequestStatus;
use App\Models\Category;
use App\Models\Company;
use App\Models\DemandRequest;
use App\Models\User;
use App\Models\Watchlist;
use App\Services\Watchlist\MatchWatchlists;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-20')]
class WatchlistDemandMatchTest extends TestCase
{
    use DatabaseTransactions;

    public function test_direct_publication_notifies_only_active_external_users_once(): void
    {
        $category = Category::factory()->create(['is_b3_prohibited' => false, 'spec_schema' => null]);
        $company = Company::factory()->buyer()->create(['alamat' => 'Bandung, Jawa Barat']);
        $buyer = User::factory()->buyer($company)->create();
        $seller = User::factory()->seller()->create();
        $otherSeller = User::factory()->seller()->create();
        $inactiveSeller = User::factory()->seller()->create(['status' => 'NONAKTIF']);
        $sameCompanyBuyer = User::factory()->buyer($company)->create();

        Watchlist::factory()->for($seller, 'user')->create([
            'kriteria' => [
                'kategori' => $category->id_categories,
                'wilayah' => 'jawa barat',
                'volume_min' => '5000',
                'harga_max' => '700',
            ],
        ]);
        Watchlist::factory()->for($seller, 'user')->create(['kriteria' => null]);
        Watchlist::factory()->for($otherSeller, 'user')->create(['kriteria' => ['wilayah' => 'Banten']]);

        foreach ([$inactiveSeller, $sameCompanyBuyer] as $excluded) {
            Watchlist::factory()->for($excluded, 'user')->create([
                'kriteria' => ['kategori' => $category->id_categories],
            ]);
        }

        $this->actingAs($buyer)->post(route('buyer.demands.store'), [
            'categories_id_categories' => $category->id_categories,
            'volume_kg' => 5000,
            'harga_maks' => 700,
            'frekuensi' => 'SEKALI',
            'action' => 'publish',
        ])->assertRedirectToRoute('buyer.demands.index')->assertSessionHas('success');

        $demand = DemandRequest::query()->where('companies_id_company', $company->id_company)->sole();
        $this->assertSame(DemandRequestStatus::TERBUKA, $demand->status);
        $notification = DB::table('notifications')->where('jenis', MatchWatchlists::DEMAND_MATCH)
            ->where('users_id_user', $seller->id_user)->sole();
        $this->assertSame($demand->id_demand_request, json_decode($notification->payload, true)['id_demand_request']);
        $this->assertNull($notification->read_at);
        foreach ([$otherSeller, $inactiveSeller, $sameCompanyBuyer] as $excluded) {
            $this->assertDatabaseMissing('notifications', [
                'jenis' => MatchWatchlists::DEMAND_MATCH,
                'users_id_user' => $excluded->id_user,
            ]);
        }
    }

    public function test_saving_a_draft_and_editing_an_open_demand_do_not_repeat_notifications(): void
    {
        $category = Category::factory()->create(['is_b3_prohibited' => false, 'spec_schema' => null]);
        $buyer = User::factory()->buyer()->create();
        $seller = User::factory()->seller()->create();
        $sellerWithPriceLimit = User::factory()->seller()->create();
        Watchlist::factory()->for($seller, 'user')->create(['kriteria' => null]);
        Watchlist::factory()->for($sellerWithPriceLimit, 'user')->create(['kriteria' => ['harga_max' => '700']]);

        $payload = [
            'categories_id_categories' => $category->id_categories,
            'volume_kg' => 5000,
            'frekuensi' => 'SEKALI',
        ];
        $notifications = DB::table('notifications')->where('jenis', MatchWatchlists::DEMAND_MATCH)
            ->where('users_id_user', $seller->id_user);

        $this->actingAs($buyer)->post(route('buyer.demands.store'), $payload + ['action' => 'draft'])
            ->assertRedirectToRoute('buyer.demands.index')->assertSessionHas('success');
        $demand = DemandRequest::query()->where('companies_id_company', $buyer->id_company)->sole();
        $this->assertSame(DemandRequestStatus::DRAF, $demand->status);
        $this->assertSame(0, $notifications->count());

        $this->put(route('buyer.demands.update', $demand), $payload + ['action' => 'publish'])
            ->assertRedirectToRoute('buyer.demands.index')->assertSessionHas('success');
        $this->assertSame(DemandRequestStatus::TERBUKA, $demand->refresh()->status);
        $this->assertSame(1, $notifications->count());
        $this->assertDatabaseMissing('notifications', [
            'jenis' => MatchWatchlists::DEMAND_MATCH,
            'users_id_user' => $sellerWithPriceLimit->id_user,
        ]);

        $this->put(route('buyer.demands.update', $demand), $payload + ['action' => 'publish', 'harga_maks' => 600])
            ->assertRedirectToRoute('buyer.demands.index')->assertSessionHas('success');
        $this->assertSame(1, $notifications->count());
        $this->assertDatabaseMissing('notifications', [
            'jenis' => MatchWatchlists::DEMAND_MATCH,
            'users_id_user' => $sellerWithPriceLimit->id_user,
        ]);
    }
}
