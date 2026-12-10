<?php

namespace App\Http\Controllers;

use App\Models\ImpactFactor;
use App\Services\ImpactFactor\ImpactFactorList;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ImpactFactorController extends Controller
{
    public function index(Request $request, ImpactFactorList $list): View
    {
        Gate::authorize('viewAny', ImpactFactor::class);

        $categoryId = filter_var($request->query('kategori'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $status = $request->query('status');
        $selectedCategory = $categoryId === false ? null : $categoryId;
        $selectedStatus = in_array($status, ['aktif', 'nonaktif'], true) ? $status : null;

        return view('impact-factors.index', $list->build($selectedCategory, $selectedStatus) + [
            'selectedCategory' => $selectedCategory,
            'selectedStatus' => $selectedStatus,
        ]);
    }
}
