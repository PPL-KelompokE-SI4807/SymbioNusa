<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreImpactFactorRequest;
use App\Models\ImpactFactor;
use App\Services\ImpactFactor\ImpactFactorList;
use App\Services\ImpactFactor\ImpactFactorService;
use Illuminate\Http\RedirectResponse;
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

    public function create(): View
    {
        Gate::authorize('create', ImpactFactor::class);

        return view('impact-factors.create');
    }

    public function store(StoreImpactFactorRequest $request, ImpactFactorService $service): RedirectResponse
    {
        $factor = $service->create($request->validated());

        return redirect()->route('admin.impact-factors.index', ['kategori' => $factor->categories_id_categories])
            ->with('success', 'Versi v'.$factor->versi.' disimpan sebagai Nonaktif.');
    }

    public function show(ImpactFactor $impactFactor, ImpactFactorService $service): View
    {
        Gate::authorize('view', $impactFactor);

        return view('impact-factors.show', $service->review($impactFactor));
    }

    public function activate(ImpactFactor $impactFactor, ImpactFactorService $service): RedirectResponse
    {
        Gate::authorize('activate', $impactFactor);
        $factor = $service->activate($impactFactor);

        return redirect()->route('admin.impact-factors.show', $factor)
            ->with('success', 'Versi v'.$factor->versi.' sekarang aktif.');
    }
}
