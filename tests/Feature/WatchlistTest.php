<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\User;
use App\Models\Watchlist;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-20')]
class WatchlistTest extends TestCase
{
    use DatabaseTransactions;

    public function test_buyer_can_view_and_keep_legacy_categories_when_editing(): void
    {
        $buyer = User::factory()->buyer()->create();
        $first = Category::factory()->create();
        $second = Category::factory()->create();
        $ids = [$first->id_categories, $second->id_categories];
        $watchlist = Watchlist::factory()->for($buyer, 'user')->create([
            'kriteria' => ['kategori' => $ids, 'lokasi' => 'Bekasi', 'volume_min_kg' => 3000, 'harga_maks' => 500],
        ]);

        $this->actingAs($buyer)->get(route('watchlists.index'))
            ->assertOk()->assertSeeText([$first->nama, $second->nama, 'Bekasi']);
        $this->get(route('watchlists.edit', $watchlist))
            ->assertOk()->assertSee('value="keep" selected', false)->assertSee('Bekasi');
        $this->put(route('watchlists.update', $watchlist), [
            'kriteria' => ['kategori' => 'keep', 'wilayah' => 'Bandung'], 'aktif' => '1',
        ])->assertRedirectToRoute('watchlists.index');
        $this->assertSame($ids, $watchlist->refresh()->kriteria['kategori']);
    }

    public function test_buyer_and_seller_can_create_watchlists_with_optional_criteria(): void
    {
        $category = Category::factory()->create();
        $buyer = User::factory()->buyer()->create();
        $seller = User::factory()->seller()->create();
        $criteria = [
            'kategori' => $category->id_categories,
            'wilayah' => 'Jawa Barat',
            'volume_min' => 1000,
            'volume_max' => 10000,
            'harga_max' => 700,
        ];

        $this->actingAs($buyer)->get(route('watchlists.create'))
            ->assertOk()->assertSee('Tambah Pantauan')->assertSee('dash-kaca');
        $this->post(route('watchlists.store'), ['kriteria' => $criteria, 'aktif' => '1'])
            ->assertRedirectToRoute('watchlists.index');
        $this->actingAs($seller)->post(route('watchlists.store'), ['aktif' => '1'])
            ->assertRedirectToRoute('watchlists.index');

        $watchlist = Watchlist::query()->where('users_id_user', $buyer->id_user)->sole();
        foreach ($criteria as $key => $value) {
            $this->assertSame($value, $watchlist->kriteria[$key]);
        }
        $this->assertNull(Watchlist::query()->where('users_id_user', $seller->id_user)->sole()->kriteria);
        $this->assertTrue($watchlist->aktif);
    }

    public function test_owner_can_update_toggle_and_delete_a_watchlist(): void
    {
        $seller = User::factory()->seller()->create();
        $watchlist = Watchlist::factory()->for($seller, 'user')->create();

        $this->actingAs($seller)->get(route('watchlists.edit', $watchlist))
            ->assertOk()->assertSee($watchlist->kriteria['wilayah']);

        $this->put(route('watchlists.update', $watchlist), [
            'kriteria' => ['wilayah' => 'Banten'],
            'aktif' => '0',
        ])->assertRedirectToRoute('watchlists.index');
        $this->assertSame(['wilayah' => 'Banten'], $watchlist->refresh()->kriteria);
        $this->assertFalse($watchlist->aktif);
        $this->get(route('watchlists.index'))->assertOk()->assertSee('Banten')->assertSee('Nonaktif');

        $this->put(route('watchlists.update', $watchlist), ['aktif' => '1'])
            ->assertRedirectToRoute('watchlists.index');
        $this->assertTrue($watchlist->refresh()->aktif);

        $this->delete(route('watchlists.destroy', $watchlist))->assertRedirectToRoute('watchlists.index');
        $this->assertModelMissing($watchlist);
    }

    public function test_other_users_in_the_same_company_cannot_access_a_watchlist(): void
    {
        $owner = User::factory()->buyer()->create();
        $otherUser = User::factory()->buyer($owner->company)->create();
        $watchlist = Watchlist::factory()->for($owner, 'user')->create(['kriteria' => ['wilayah' => 'Wilayah Privat']]);

        $this->actingAs($otherUser)->get(route('watchlists.index'))
            ->assertOk()->assertDontSee('Wilayah Privat');
        $this->get(route('watchlists.edit', $watchlist))->assertForbidden();
        $this->put(route('watchlists.update', $watchlist), ['aktif' => '0'])->assertForbidden();
        $this->delete(route('watchlists.destroy', $watchlist))->assertForbidden();
        $this->assertModelExists($watchlist);
        $this->assertTrue($watchlist->refresh()->aktif);
    }

    public function test_admin_and_inspector_are_forbidden_from_using_watchlists(): void
    {
        foreach ([User::factory()->admin()->create(), User::factory()->inspector()->create()] as $user) {
            $this->actingAs($user)->get(route('watchlists.index'))->assertForbidden();
            $this->post(route('watchlists.store'), ['aktif' => '1'])->assertForbidden();
        }
    }

    public function test_invalid_category_and_ranges_are_rejected(): void
    {
        $buyer = User::factory()->buyer()->create();

        $this->actingAs($buyer)->post(route('watchlists.store'), [
            'kriteria' => [
                'kategori' => 'tidak-valid',
                'volume_min' => 200,
                'volume_max' => 100,
                'harga_min' => -1,
            ],
            'aktif' => '1',
        ])->assertSessionHasErrors(['kriteria.kategori', 'kriteria.volume_max', 'kriteria.harga_min']);

        $this->assertDatabaseMissing('watchlists', ['users_id_user' => $buyer->id_user]);
    }
}
