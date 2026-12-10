<?php

namespace App\Services\ImpactFactor;

use App\Models\Category;
use App\Models\ImpactFactor;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ImpactFactorService
{
    /**
     * @param  array{
     *     categories_id_categories: int|string,
     *     ef_buang: int|float|string,
     *     ef_virgin: int|float|string,
     *     ef_proses: int|float|string,
     *     ef_trans: int|float|string,
     *     substitution_rate: int|float|string,
     *     harga_virgin_ref: int|float|string,
     *     biaya_buang_ref: int|float|string,
     *     berlaku_dari: string
     * }  $parameters
     */
    public function create(array $parameters): ImpactFactor
    {
        return DB::transaction(function () use ($parameters): ImpactFactor {
            $category = Category::query()->lockForUpdate()->find($parameters['categories_id_categories']);

            if ($category === null || $category->status !== 'AKTIF' || $category->is_b3_prohibited) {
                throw ValidationException::withMessages([
                    'categories_id_categories' => 'Pilih kategori material aktif dan non-B3.',
                ]);
            }

            // Baca versi terbaru setelah mendapatkan kunci kategori, termasuk di dalam transaksi luar.
            $latestVersion = $category->impactFactors()
                ->orderByDesc('versi')
                ->lockForUpdate()
                ->value('versi');

            return $category->impactFactors()->create([
                'ef_buang' => $parameters['ef_buang'],
                'ef_virgin' => $parameters['ef_virgin'],
                'ef_proses' => $parameters['ef_proses'],
                'ef_trans' => $parameters['ef_trans'],
                'substitution_rate' => $parameters['substitution_rate'],
                'harga_virgin_ref' => $parameters['harga_virgin_ref'],
                'biaya_buang_ref' => $parameters['biaya_buang_ref'],
                'berlaku_dari' => $parameters['berlaku_dari'],
                'versi' => (int) $latestVersion + 1,
                'aktif' => false,
            ]);
        }, attempts: 3);
    }
}
