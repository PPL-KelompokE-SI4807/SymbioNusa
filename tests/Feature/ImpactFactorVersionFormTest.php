<?php

namespace Tests\Feature;

use App\Livewire\ImpactFactorVersionForm;
use App\Models\Category;
use App\Models\ImpactFactor;
use App\Models\ImpactLog;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-7')]
class ImpactFactorVersionFormTest extends TestCase
{
    use DatabaseTransactions;

    public function test_admin_can_save_a_new_nonactive_version_from_the_form(): void
    {
        $category = Category::factory()->create();
        $active = ImpactFactor::factory()->create(['categories_id_categories' => $category->id_categories, 'aktif' => true]);

        $this->actingAs(User::factory()->admin()->create());
        $this->get(route('admin.impact-factors.index'))->assertSee(route('admin.impact-factors.create'));
        $this->get(route('admin.impact-factors.create'))->assertOk()->assertSee('Hitung Pratinjau');

        $this->post(route('admin.impact-factors.store'), $this->parameters() + [
            'categories_id_categories' => $category->id_categories,
            'berlaku_dari' => '2027-01-01',
            'aktif' => true,
            'versi' => 42,
        ])->assertRedirect(route('admin.impact-factors.index', ['kategori' => $category->id_categories]));

        $this->assertDatabaseHas('impact_factors', [
            'categories_id_categories' => $category->id_categories,
            'versi' => 2,
            'aktif' => false,
        ]);
        $this->assertTrue($active->fresh()->aktif);
    }

    public function test_invalid_save_returns_to_form_with_its_entered_values(): void
    {
        $category = Category::factory()->create();

        $this->actingAs(User::factory()->admin()->create())
            ->from(route('admin.impact-factors.create'))
            ->post(route('admin.impact-factors.store'), array_replace($this->parameters(), [
                'categories_id_categories' => $category->id_categories,
                'berlaku_dari' => '2027-01-01',
                'substitution_rate' => '1.5',
            ]))->assertRedirect(route('admin.impact-factors.create'))
            ->assertSessionHasErrors(['substitution_rate'])
            ->assertSessionHasInput('ef_buang', '0.50');

        $this->assertDatabaseMissing('impact_factors', ['categories_id_categories' => $category->id_categories]);
    }

    public function test_preview_estimates_impact_without_persisting_a_factor_or_log(): void
    {
        $factorCount = ImpactFactor::count();
        $logCount = ImpactLog::count();
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(ImpactFactorVersionForm::class)
            ->set('parameters', $this->parameters())
            ->call('preview')
            ->assertHasNoErrors()
            ->assertSet('estimate.co2e_net_kg', '5290.00')
            ->assertSee('5.290,00 kg CO₂e')
            ->set('sample.sample_weight', '0')
            ->call('preview')
            ->assertHasErrors(['sample_weight' => 'min'])
            ->assertSet('estimate', null);

        $this->assertSame($factorCount, ImpactFactor::count());
        $this->assertSame($logCount, ImpactLog::count());
    }

    public function test_non_admin_cannot_open_save_or_calculate_preview(): void
    {
        $this->actingAs(User::factory()->buyer()->create());

        $this->get(route('admin.impact-factors.create'))->assertForbidden();
        $this->post(route('admin.impact-factors.store'))->assertForbidden();
        Livewire::test(ImpactFactorVersionForm::class)->assertForbidden();
    }

    /** @return array<string, string> */
    private function parameters(): array
    {
        return [
            'ef_buang' => '0.50',
            'ef_virgin' => '1.20',
            'ef_proses' => '0.15',
            'ef_trans' => '0.10',
            'substitution_rate' => '0.60',
            'harga_virgin_ref' => '1500.00',
            'biaya_buang_ref' => '150.00',
        ];
    }
}
