<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function issueAccount(User $actor): bool
    {
        return $actor->role === 'ADMIN' && $actor->status === 'AKTIF';
    }
}
