<?php

namespace App\Http\Controllers\Seller;

use App\Enums\SupplyFrequency;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSupplyScheduleRequest;
use App\Http\Requests\UpdateSupplyScheduleRequest;
use App\Models\Listing;
use App\Models\SupplySchedule;
use App\Models\User;
use App\Services\SupplySchedule\SupplyScheduleService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplyScheduleController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        protected SupplyScheduleService $scheduleService
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', SupplySchedule::class);

        /** @var User $user */
        $user = $request->user();
        $data = $this->scheduleService->getSellerDashboardData((int) $user->id_company, $request->all());

        return view('seller.schedules.index', $data);
    }

    public function create(Request $request): View
    {
        $this->authorize('create', SupplySchedule::class);

        /** @var User $user */
        $user = $request->user();
        $listings = Listing::query()
            ->forCompany((int) $user->id_company)
            ->where('status', '!=', 'DIARSIPKAN')
            ->with('category')
            ->orderBy('judul')
            ->get();

        $selectedListingId = $request->integer('listing') ?: null;

        return view('seller.schedules.create', compact('listings', 'selectedListingId'));
    }

    public function store(StoreSupplyScheduleRequest $request): RedirectResponse
    {
        $this->scheduleService->createSchedule($request->validated());

        return redirect()
            ->route('seller.schedules.index')
            ->with('status', 'Jadwal pasokan berkala berhasil dibuat.');
    }

    public function edit(SupplySchedule $schedule): View
    {
        $this->authorize('update', $schedule);

        $schedule->load(['listing.category']);
        $previewDates = $this->scheduleService->previewNextOccurrences(
            $schedule->frekuensi ?? SupplyFrequency::MINGGUAN,
            $schedule->mulai?->toDateString() ?? now()->toDateString(),
            $schedule->selesai?->toDateString(),
            4
        );

        return view('seller.schedules.edit', compact('schedule', 'previewDates'));
    }

    public function update(UpdateSupplyScheduleRequest $request, SupplySchedule $schedule): RedirectResponse
    {
        $this->scheduleService->updateSchedule($schedule, $request->validated());

        return redirect()
            ->route('seller.schedules.index')
            ->with('status', 'Jadwal pasokan berhasil diperbarui. Perubahan tidak memengaruhi periode yang sudah dipesan.');
    }

    public function stop(SupplySchedule $schedule): RedirectResponse
    {
        $this->authorize('stop', $schedule);

        $this->scheduleService->stopSchedule($schedule);

        return redirect()
            ->route('seller.schedules.index')
            ->with('status', 'Jadwal pasokan berhasil dihentikan.');
    }
}
