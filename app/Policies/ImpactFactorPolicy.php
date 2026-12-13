<?php

namespace App\Policies;

use App\Models\User;

class ImpactFactorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->role === 'ADMIN' && $user->status === 'AKTIF';
    }

    public function view(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function activate(User $user): bool
    {
        return $this->viewAny($user);
    }
}
