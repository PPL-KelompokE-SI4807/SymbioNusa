<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Watchlist;

class WatchlistPolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['BUYER', 'SELLER'], true);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, Watchlist $watchlist): bool
    {
        return $this->viewAny($user) && $user->id_user === $watchlist->users_id_user;
    }

    public function delete(User $user, Watchlist $watchlist): bool
    {
        return $this->update($user, $watchlist);
    }
}
