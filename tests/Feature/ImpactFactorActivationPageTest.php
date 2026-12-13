<?php

namespace Tests\Feature;

use App\Models\ImpactFactor;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-7')]
class ImpactFactorActivationPageTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_can_review_and_activate_a_version_from_its_detail_page(): void
    {
        $previous = ImpactFactor::factory()->create(['aktif' => true]);
        $next = ImpactFactor::factory()->create(['categories_id_categories' => $previous->categories_id_categories, 'versi' => 2]);
        $details = route('admin.impact-factors.show', $next);
        $this->actingAs(User::factory()->admin()->create());

        $this->get(route('admin.impact-factors.index', ['kategori' => $next->categories_id_categories]))
            ->assertOk()->assertSee($details);
        $this->get($details)->assertOk()->assertSee('0,5000 kg CO₂e/kg')
            ->assertSeeInOrder(['Versi aktif saat ini', 'v1', 'Versi yang diaktifkan', 'v2', 'Aktifkan Versi v2']);

        $this->from($details)->post(route('admin.impact-factors.activate', $next))->assertRedirect($details)
            ->assertSessionHas('success', 'Versi v2 sekarang aktif.');

        $this->assertTrue($next->fresh()->aktif);
        $this->assertFalse($previous->fresh()->aktif);
        $this->get($details)->assertOk()->assertSee('Versi ini aktif')->assertDontSee('Aktifkan Versi v2');
    }

    public function test_future_version_shows_why_activation_is_unavailable_and_rejects_direct_post(): void
    {
        $factor = ImpactFactor::factory()->create(['berlaku_dari' => now('Asia/Jakarta')->addDay()->toDateString()]);
        $details = route('admin.impact-factors.show', $factor);
        $this->actingAs(User::factory()->admin()->create());

        $this->get($details)->assertOk()->assertSee('Versi hanya bisa diaktifkan mulai tanggal berlaku.')
            ->assertDontSee('Aktifkan Versi v1');
        $this->from($details)->post(route('admin.impact-factors.activate', $factor))->assertRedirect($details)
            ->assertSessionHasErrors('berlaku_dari');

        $this->assertFalse($factor->fresh()->aktif);
    }

    public function test_non_admin_cannot_view_or_activate_a_version(): void
    {
        $factor = ImpactFactor::factory()->create();
        $this->actingAs(User::factory()->buyer()->create());

        $this->get(route('admin.impact-factors.show', $factor))->assertForbidden();
        $this->post(route('admin.impact-factors.activate', $factor))->assertForbidden();
        $this->assertFalse($factor->fresh()->aktif);
    }
}
