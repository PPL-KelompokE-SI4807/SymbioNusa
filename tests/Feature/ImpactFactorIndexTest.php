<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ImpactFactor;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-7')]
class ImpactFactorIndexTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_can_see_active_and_historical_versions_in_the_admin_menu(): void
    {
        $category = Category::factory()->create(['nama' => 'Kategori Uji Parameter']);
        ImpactFactor::factory()->create([
            'categories_id_categories' => $category->id_categories,
            'versi' => 2,
            'aktif' => true,
            'berlaku_dari' => '2026-12-10',
        ]);
        ImpactFactor::factory()->create([
            'categories_id_categories' => $category->id_categories,
            'versi' => 1,
            'aktif' => false,
        ]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.impact-factors.index', ['kategori' => $category->id_categories]))
            ->assertOk()
            ->assertSee('Parameter Dampak & Faktor Emisi')
            ->assertSeeInOrder(['Kategori Uji Parameter', 'v2', '0,5000', '1.500,00', '10 Des 2026', 'Aktif', 'v1', 'Nonaktif'])
            ->assertSee('Hasil historis tetap memakai versi saat order selesai.');
    }

    public function test_filters_apply_together_and_preserve_query_when_paginating(): void
    {
        $category = Category::factory()->create();
        $active = ImpactFactor::factory()->create(['categories_id_categories' => $category->id_categories, 'versi' => 22, 'aktif' => true]);
        $historical = ImpactFactor::factory()->count(21)->sequence(fn ($sequence) => ['versi' => $sequence->index + 1])
            ->create(['categories_id_categories' => $category->id_categories]);
        $other = ImpactFactor::factory()->create();

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.impact-factors.index', [
            'kategori' => $category->id_categories,
            'status' => 'nonaktif',
            'page' => 2,
        ]))->assertOk()->assertSee('Reset filter');

        $factors = $response->viewData('factors');
        $this->assertSame(21, $factors->total());
        $this->assertSame([$historical->first()->id_impact_factor], $factors->getCollection()->modelKeys());
        $this->assertNotContains($active->id_impact_factor, $factors->getCollection()->modelKeys());
        $this->assertNotContains($other->id_impact_factor, $factors->getCollection()->modelKeys());
        $this->assertStringContainsString('kategori='.$category->id_categories, $factors->previousPageUrl());
        $this->assertStringContainsString('status=nonaktif', $factors->previousPageUrl());
    }

    public function test_admin_gets_an_empty_state_for_filters_without_matching_versions(): void
    {
        $factor = ImpactFactor::factory()->create(['aktif' => true]);

        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.impact-factors.index', ['kategori' => $factor->categories_id_categories, 'status' => 'nonaktif']))
            ->assertOk()
            ->assertSee('Tidak ada versi yang cocok')
            ->assertSee('Reset filter');
    }

    public function test_guest_and_non_admin_cannot_open_the_version_list(): void
    {
        $url = route('admin.impact-factors.index');
        $this->get($url)->assertRedirect(route('login'));

        foreach ([User::factory()->seller(), User::factory()->buyer(), User::factory()->inspector(), User::factory()->admin()->nonaktif()] as $factory) {
            $this->actingAs($factory->create())->get($url)->assertForbidden();
        }
    }
}
