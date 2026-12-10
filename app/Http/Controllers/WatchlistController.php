<?php

namespace App\Http\Controllers;

use App\Http\Requests\WatchlistRequest;
use App\Models\Category;
use App\Models\Watchlist;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class WatchlistController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Watchlist::class);

        $watchlists = Watchlist::query()
            ->where('users_id_user', $request->user()->getAuthIdentifier())
            ->orderByDesc('id_watchlist');

        return view('watchlists.index', [
            'watchlists' => $watchlists->paginate(15),
            'activeCount' => (clone $watchlists)->reorder()->where('aktif', true)->count(),
            'categories' => Category::query()->pluck('nama', 'id_categories'),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Watchlist::class);

        return $this->form(new Watchlist(['aktif' => true]));
    }

    public function store(WatchlistRequest $request): RedirectResponse
    {
        Watchlist::query()->create([
            ...$request->validated(),
            'users_id_user' => $request->user()->getAuthIdentifier(),
        ]);

        return to_route('watchlists.index')->with('success', 'Pantauan ditambahkan.');
    }

    public function edit(Watchlist $watchlist): View
    {
        Gate::authorize('update', $watchlist);

        return $this->form($watchlist);
    }

    public function update(WatchlistRequest $request, Watchlist $watchlist): RedirectResponse
    {
        $watchlist->update([
            'kriteria' => $request->validated('kriteria'),
            'aktif' => $request->boolean('aktif'),
        ]);

        return to_route('watchlists.index')->with('success', 'Pantauan diperbarui.');
    }

    public function destroy(Watchlist $watchlist): RedirectResponse
    {
        Gate::authorize('delete', $watchlist);
        $watchlist->delete();

        return to_route('watchlists.index')->with('success', 'Pantauan dihapus.');
    }

    private function form(Watchlist $watchlist): View
    {
        return view('watchlists.form', [
            'watchlist' => $watchlist,
            'categories' => Category::query()->orderBy('nama')->pluck('nama', 'id_categories'),
        ]);
    }
}
