<?php

namespace Tests\Feature;

use App\Http\Requests\StoreImpactFactorRequest;
use App\Models\Category;
use App\Models\ImpactFactor;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

#[Group('SYM-7')]
class ImpactFactorRequestTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Route::post('/_test/impact-factors', fn (StoreImpactFactorRequest $request) => response()->json($request->validated()))
            ->middleware(['web', 'auth']);
    }

    public function test_active_admin_can_manage_factors_and_submit_valid_parameters(): void
    {
        $admin = User::factory()->admin()->create();
        $factor = ImpactFactor::factory()->create();
        $payload = $this->validPayload($factor->categories_id_categories);

        $this->assertTrue($admin->can('viewAny', ImpactFactor::class));
        $this->assertTrue($admin->can('view', $factor));
        $this->assertTrue($admin->can('activate', $factor));

        $this->actingAs($admin)->postJson('/_test/impact-factors', $payload + ['versi' => 10, 'aktif' => true])
            ->assertOk()
            ->assertExactJson($payload);
    }

    public function test_only_active_admin_can_manage_impact_factors(): void
    {
        $factor = ImpactFactor::factory()->create();
        $this->postJson('/_test/impact-factors')->assertUnauthorized();

        foreach ([User::factory()->seller(), User::factory()->buyer(), User::factory()->inspector(), User::factory()->admin()->nonaktif()] as $factory) {
            $user = $factory->create();

            $this->assertFalse($user->can('viewAny', ImpactFactor::class));
            $this->assertFalse($user->can('view', $factor));
            $this->assertFalse($user->can('activate', $factor));
            $this->actingAs($user)->postJson('/_test/impact-factors', $this->validPayload($factor->categories_id_categories))
                ->assertForbidden();
        }
    }

    public function test_new_factor_requires_an_active_non_b3_category(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        foreach ([0, Category::factory()->archived()->create()->id_categories, Category::factory()->b3()->create()->id_categories] as $categoryId) {
            $this->postJson('/_test/impact-factors', $this->validPayload($categoryId))
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['categories_id_categories' => 'Pilih kategori material aktif dan non-B3.']);
        }
    }

    public function test_new_factor_rejects_invalid_ranges_precision_and_dates(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $payload = $this->validPayload(Category::factory()->create()->id_categories);

        $this->postJson('/_test/impact-factors', array_replace($payload, [
            'ef_buang' => '-0.1',
            'ef_virgin' => '10000',
            'ef_proses' => '0.00001',
            'ef_trans' => 'abc',
            'substitution_rate' => '1.01',
            'harga_virgin_ref' => '10000000000',
            'biaya_buang_ref' => '1.001',
            'berlaku_dari' => '2027-02-30',
        ]))->assertUnprocessable()->assertJsonValidationErrors([
            'ef_buang', 'ef_virgin', 'ef_proses', 'ef_trans', 'substitution_rate',
            'harga_virgin_ref', 'biaya_buang_ref', 'berlaku_dari',
        ])->assertJsonPath('errors.substitution_rate.0', 'Substitution rate harus antara 0 dan 1.');

        $this->postJson('/_test/impact-factors')->assertUnprocessable()->assertJsonValidationErrors(array_keys($payload));
    }

    /** @return array<string, int|string> */
    private function validPayload(int $categoryId): array
    {
        return [
            'categories_id_categories' => $categoryId,
            'ef_buang' => '9999.9999',
            'ef_virgin' => '1.2000',
            'ef_proses' => '0',
            'ef_trans' => '0.1000',
            'substitution_rate' => '1',
            'harga_virgin_ref' => '9999999999.99',
            'biaya_buang_ref' => '150.00',
            'berlaku_dari' => '2027-01-01',
        ];
    }
}
