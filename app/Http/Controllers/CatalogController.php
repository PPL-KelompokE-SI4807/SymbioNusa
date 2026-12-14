<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Listing;
use App\Services\Listing\ListingService;
use App\Services\Review\PartnerScoreService;
use App\Services\SupplySchedule\SupplyScheduleService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function __construct(
        protected ListingService $listingService,
        protected SupplyScheduleService $scheduleService
    ) {}

    public function index(Request $request, PartnerScoreService $scores): View
    {
        $categories = Category::where('status', 'AKTIF')
            ->where('is_b3_prohibited', 0)
            ->orderBy('nama')
            ->get();

        $listings = $this->listingService->getCatalogListings($request->all());
        $companyIds = $listings->getCollection()->pluck('companies_id_company')->unique()->values()->all();
        $partnerScores = $scores->forCompanies($companyIds);

        return view('catalog.index', compact('listings', 'categories', 'partnerScores'));
    }

    public function show(Listing $listing, PartnerScoreService $scores): View
    {
        if (! $listing->isPublished() || ! $listing->company?->isVerified()) {
            abort(404);
        }

        $listing->load(['category', 'company', 'activeAttachments']);
        $partnerScore = $scores->forCompany($listing->companies_id_company);
        $schedules = $this->scheduleService->getCatalogSchedules($listing);

        return view('catalog.show', compact('listing', 'partnerScore', 'schedules'));
    }
}
