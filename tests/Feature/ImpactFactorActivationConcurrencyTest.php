<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ImpactFactor;
use App\Services\ImpactFactor\ImpactFactorService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-7')]
class ImpactFactorActivationConcurrencyTest extends TestCase
{
    public function test_overlapping_activations_serialize_on_the_category(): void
    {
        $primary = DB::getDefaultConnection();
        $contender = 'impact_factor_contender';
        config(['database.connections.'.$contender => config('database.connections.'.$primary)]);
        DB::connection($contender)->statement('SET SESSION innodb_lock_wait_timeout = 1');

        // Kedua koneksi harus bisa membaca kategori yang sudah disimpan.
        $category = Category::factory()->create();

        try {
            $second = ImpactFactor::factory()->create(['categories_id_categories' => $category->id_categories, 'versi' => 2]);
            $third = ImpactFactor::factory()->create(['categories_id_categories' => $category->id_categories, 'versi' => 3]);
            $service = app(ImpactFactorService::class);

            DB::transaction(function () use ($primary, $contender, $second, $third, $service): void {
                $service->activate($second);

                DB::setDefaultConnection($contender);
                try {
                    $service->activate($third);
                    $this->fail('Koneksi kedua seharusnya menunggu kunci kategori.');
                } catch (QueryException $exception) {
                    $this->assertSame(1205, $exception->errorInfo[1]);
                    $this->assertStringContainsString('`categories`', $exception->getSql());
                } finally {
                    DB::setDefaultConnection($primary);
                }
            });

            $this->assertSame([2], $category->impactFactors()->where('aktif', true)->pluck('versi')->all());

            DB::setDefaultConnection($contender);
            $this->assertTrue($service->activate($third)->aktif);
            $this->assertSame([3], $category->impactFactors()->where('aktif', true)->pluck('versi')->all());
        } finally {
            DB::setDefaultConnection($primary);
            DB::purge($contender);
            $category->impactFactors()->delete();
            $category->delete();
        }
    }
}
