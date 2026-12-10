<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\ImpactFactor;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ImpactFactor> */
class ImpactFactorFactory extends Factory
{
    protected $model = ImpactFactor::class;

    public function definition(): array
    {
        return [
            'categories_id_categories' => Category::factory(),
            'ef_buang' => '0.5000',
            'ef_virgin' => '1.2000',
            'ef_proses' => '0.1500',
            'ef_trans' => '0.1000',
            'substitution_rate' => '0.60',
            'harga_virgin_ref' => '1500.00',
            'biaya_buang_ref' => '150.00',
            'versi' => 1,
            'berlaku_dari' => now()->toDateString(),
            'aktif' => false,
        ];
    }
}
