<?php

namespace App\Services\ImpactFactor;

use App\Models\Category;
use App\Models\ImpactFactor;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class ImpactFactorList
{
    /** @return array{factors: LengthAwarePaginator<int, ImpactFactor>, categories: Collection<int, Category>} */
    public function build(?int $categoryId, ?string $status): array
    {
        $query = ImpactFactor::query()->with('category');

        if ($categoryId !== null) {
            $query->where('categories_id_categories', $categoryId);
        }

        if ($status !== null) {
            $query->where('aktif', $status === 'aktif');
        }

        return [
            'factors' => $query->orderBy('categories_id_categories')->orderByDesc('versi')->paginate(20)
                ->appends(array_filter(['kategori' => $categoryId, 'status' => $status])),
            'categories' => Category::query()->whereHas('impactFactors')->orderBy('nama')->get(['id_categories', 'nama']),
        ];
    }
}
