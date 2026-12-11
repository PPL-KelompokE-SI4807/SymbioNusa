<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\DeleteReviewRequest;
use App\Models\Review;
use App\Services\Review\ReviewModerationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReviewModerationController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Review::class);

        $filters = $request->validate([
            'rating' => ['nullable', 'integer', 'between:1,5'],
            'mulai' => ['nullable', 'date_format:Y-m-d'],
            'akhir' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('mulai'), 'after_or_equal:mulai')],
        ]);

        $reviews = Review::query()->with(['purchaseOrder', 'authorCompany', 'targetCompany']);

        if (isset($filters['rating'])) {
            $reviews->where('rating', $filters['rating']);
        }

        if (isset($filters['mulai']) || isset($filters['akhir'])) {
            $reviews->whereHas('purchaseOrder.statusHistory', function ($history) use ($filters): void {
                $history->where('ke', OrderStatus::SELESAI->value);

                if (isset($filters['mulai'])) {
                    $history->where('waktu', '>=', $filters['mulai'].' 00:00:00');
                }

                if (isset($filters['akhir'])) {
                    $history->where('waktu', '<', Carbon::parse($filters['akhir'])->addDay()->startOfDay());
                }
            });
        }

        return view('admin.reviews.index', [
            'reviews' => $reviews->orderByDesc('id_review')->paginate(15)->withQueryString(),
            'filters' => $filters,
        ]);
    }

    public function destroy(DeleteReviewRequest $request, Review $review, ReviewModerationService $moderation): RedirectResponse
    {
        $moderation->delete($review, $request->user(), $request->validated('alasan'), $request->ip());

        return to_route('admin.reviews.index')->with('status', 'Ulasan berhasil dihapus.');
    }
}
