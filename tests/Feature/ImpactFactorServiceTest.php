<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ImpactFactor;
use App\Services\ImpactFactor\ImpactFactorService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-7')]
class ImpactFactorServiceTest extends TestCase
{
    use DatabaseTransactions;

    public function test_new_versions_are_numbered_per_category_and_saved_inactive(): void
    {
        $category = Category::factory()->create();
        $otherCategory = Category::factory()->create();
        $service = app(ImpactFactorService::class);

        $first = $service->create($this->parametersFor($category));
        $second = $service->create(array_replace($this->parametersFor($category), ['ef_buang' => '0.6000']));
        $other = $service->create($this->parametersFor($otherCategory));

        $this->assertSame(1, $first->refresh()->versi);
        $this->assertSame(2, $second->refresh()->versi);
        $this->assertSame(1, $other->refresh()->versi);
        $this->assertFalse($first->aktif);
        $this->assertFalse($second->aktif);
        $this->assertSame($otherCategory->id_categories, $other->categories_id_categories);
        $this->assertSame('0.5000', $first->ef_buang);
        $this->assertSame('0.6000', $second->ef_buang);
        $this->assertSame('2027-01-01', $second->berlaku_dari->toDateString());
    }

    public function test_saving_new_version_preserves_existing_active_and_historical_factors(): void
    {
        $category = Category::factory()->create();
        $active = ImpactFactor::factory()->create([
            'categories_id_categories' => $category->id_categories,
            'versi' => 2,
            'aktif' => true,
        ]);
        $historical = ImpactFactor::factory()->create([
            'categories_id_categories' => $category->id_categories,
            'versi' => 3,
            'berlaku_dari' => null,
        ]);

        $created = app(ImpactFactorService::class)->create($this->parametersFor($category));

        $this->assertSame(4, $created->versi);
        $this->assertTrue($active->fresh()->aktif);
        $this->assertNull($historical->fresh()->berlaku_dari);
        $this->assertSame(3, $category->impactFactors()->count());
    }

    public function test_create_rechecks_category_eligibility_before_writing(): void
    {
        $category = Category::factory()->create();
        $parameters = $this->parametersFor($category);
        $category->update(['status' => 'ARSIP']);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Pilih kategori material aktif dan non-B3.');

        app(ImpactFactorService::class)->create($parameters);
    }

    public function test_activation_replaces_current_version_only_in_the_same_category(): void
    {
        $current = ImpactFactor::factory()->create(['aktif' => true]);
        $otherCategoryFactor = ImpactFactor::factory()->create(['aktif' => true]);
        $next = ImpactFactor::factory()->create([
            'categories_id_categories' => $current->categories_id_categories,
            'versi' => 2,
            'berlaku_dari' => now('Asia/Jakarta')->toDateString(),
        ]);
        $service = app(ImpactFactorService::class);

        $this->assertTrue($service->activate($next)->aktif);
        $this->assertTrue($service->activate($next)->aktif);
        $this->assertFalse($current->fresh()->aktif);
        $this->assertTrue($otherCategoryFactor->fresh()->aktif);
        $this->assertSame(1, $next->category->impactFactors()->where('aktif', true)->count());
        $this->assertSame(2, $next->category->impactFactors()->count());
    }

    public function test_dsk_pbi03_086_activation_rejects_versions_before_their_effective_date(): void
    {
        $active = ImpactFactor::factory()->create(['aktif' => true, 'versi' => 1]);
        $queued = ImpactFactor::factory()->create([
            'categories_id_categories' => $active->categories_id_categories,
            'versi' => 3,
            'berlaku_dari' => now('Asia/Jakarta')->addDay()->toDateString(),
        ]);

        try {
            app(ImpactFactorService::class)->activate($queued);
            $this->fail('Versi dengan tanggal berlaku mendatang harus ditolak.');
        } catch (ValidationException $exception) {
            $this->assertStringContainsString('Versi hanya bisa diaktifkan mulai tanggal berlaku.', $exception->getMessage());
        }

        $this->assertTrue($active->fresh()->aktif);
        $this->assertFalse($queued->fresh()->aktif);
    }

    public function test_activation_rejects_incomplete_legacy_versions(): void
    {
        $incomplete = ImpactFactor::factory()->create(['ef_buang' => null]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Parameter versi belum lengkap.');

        app(ImpactFactorService::class)->activate($incomplete);
    }

    public function test_activation_cannot_replace_an_active_factor_with_an_older_version(): void
    {
        $previous = ImpactFactor::factory()->create();
        ImpactFactor::factory()->create([
            'categories_id_categories' => $previous->categories_id_categories,
            'versi' => 2,
            'aktif' => true,
        ]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('Versi yang lebih baru sudah aktif untuk kategori ini.');

        app(ImpactFactorService::class)->activate($previous);
    }

    private function parametersFor(Category $category): array
    {
        return [
            'categories_id_categories' => $category->id_categories,
            'ef_buang' => '0.5000',
            'ef_virgin' => '1.2000',
            'ef_proses' => '0.1500',
            'ef_trans' => '0.1000',
            'substitution_rate' => '0.60',
            'harga_virgin_ref' => '1500.00',
            'biaya_buang_ref' => '150.00',
            'berlaku_dari' => '2027-01-01',
        ];
    }
}
