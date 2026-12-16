<?php

namespace App\Policies;

use App\Models\ComplianceNote;
use App\Models\User;

class ComplianceNotePolicy
{
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['ADMIN', 'SELLER', 'BUYER'], true);
    }

    public function manage(User $user): bool
    {
        return $user->role === 'ADMIN';
    }

    public function view(User $user, ComplianceNote $complianceNote): bool
    {
        if ($user->role === 'ADMIN') {
            return true;
        }

        if (in_array($user->role, ['SELLER', 'BUYER'], true) && $user->id_company !== null) {
            return (int) $complianceNote->companies_id_company === (int) $user->id_company;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->role === 'ADMIN';
    }

    public function update(User $user, ComplianceNote $complianceNote): bool
    {
        return $user->role === 'ADMIN';
    }

    public function export(User $user): bool
    {
        return $user->role === 'ADMIN';
    }

    public function delete(User $user, ComplianceNote $complianceNote): bool
    {
        return $user->role === 'ADMIN'
            && (int) $complianceNote->users_id_user === (int) $user->id_user;
    }
}
