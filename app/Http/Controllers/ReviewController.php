<?php

namespace App\Http\Controllers;

use App\Enums\OrderStatus;
use App\Http\Requests\StoreReviewRequest;
use App\Http\Requests\UpdateReviewRequest;
use App\Models\PurchaseOrder;
use App\Models\Review;
use App\Models\User;
use App\Services\Review\PartnerScoreService;
use App\Services\Review\ReviewService;
use App\Services\Review\ReviewSubmissionGuard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewHistory', Review::class);
        $user = $request->user();

        return view('reviews.index', [
            'orders' => $this->completedOrders($user)->with(['buyer', 'seller'])
                ->orderByDesc('id_purchase_order')->paginate(10, pageName: 'orders_page')->withQueryString(),
            'reviews' => $this->history($user),
            'isBuyer' => $user->activeRole() === 'BUYER',
        ]);
    }

    public function create(Request $request, PurchaseOrder $purchaseOrder, ReviewSubmissionGuard $submissions, PartnerScoreService $scores): View|RedirectResponse
    {
        Gate::authorize('create', [Review::class, $purchaseOrder]);
        $user = $request->user();

        if ($submissions->hasSubmitted($purchaseOrder->id_purchase_order, $user->id_company)) {
            $review = Review::query()
                ->where('purchase_orders_id_purchase_order', $purchaseOrder->id_purchase_order)
                ->where('companies_id_company', $user->id_company)
                ->first();

            if ($review !== null) {
                return to_route('reviews.show', $review);
            }

            return to_route('reviews.index')->with('review_notice', ReviewSubmissionGuard::DUPLICATE_MESSAGE);
        }

        $partner = $user->activeRole() === 'BUYER' ? $purchaseOrder->seller : $purchaseOrder->buyer;

        return view('reviews.show', [
            'order' => $purchaseOrder,
            'partner' => $partner,
            'partnerScore' => $partner ? $scores->forCompany($partner->id_company) : null,
            'review' => null,
            'editable' => true,
            'reviews' => $this->history($user),
        ]);
    }

    public function store(StoreReviewRequest $request, PurchaseOrder $purchaseOrder, ReviewService $service): RedirectResponse
    {
        $review = $service->store($purchaseOrder, $request->user(), $request->validated());

        return to_route('reviews.show', $review)->with('status', 'Ulasan berhasil dikirim.');
    }

    public function show(Request $request, Review $review, PartnerScoreService $scores): View
    {
        $review->load(['purchaseOrder', 'targetCompany']);
        Gate::authorize('view', $review);
        $partner = $review->targetCompany;

        return view('reviews.show', [
            'order' => $review->purchaseOrder,
            'partner' => $partner,
            'partnerScore' => $partner ? $scores->forCompany($partner->id_company) : null,
            'review' => $review,
            'editable' => Gate::allows('update', $review),
            'reviews' => $this->history($request->user()),
        ]);
    }

    public function update(UpdateReviewRequest $request, Review $review, ReviewService $service): RedirectResponse
    {
        $service->update($review, $request->user(), $request->validated());

        return to_route('reviews.show', $review)->with('status', 'Ulasan berhasil diperbarui.');
    }

    /** @return Builder<PurchaseOrder> */
    private function completedOrders(User $user): Builder
    {
        $companyColumn = $user->activeRole() === 'BUYER' ? 'companies_id_buyer' : 'companies_id_seller';

        return PurchaseOrder::query()->where('status', OrderStatus::SELESAI)->where($companyColumn, $user->id_company);
    }

    /** @return LengthAwarePaginator<int, Review> */
    private function history(User $user): LengthAwarePaginator
    {
        return Review::query()->with(['purchaseOrder', 'targetCompany'])
            ->where('companies_id_company', $user->id_company)
            ->whereIn('purchase_orders_id_purchase_order', $this->completedOrders($user)->select('id_purchase_order'))
            ->orderByDesc('id_review')->paginate(10, pageName: 'history_page')->withQueryString();
    }
}
