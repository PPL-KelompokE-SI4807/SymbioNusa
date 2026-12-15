<?php

namespace App\Policies;

use App\Enums\SupplyScheduleStatus;
use App\Models\SupplySchedule;
use App\Models\User;

class SupplySchedulePolicy
{
    /**
     * Menentukan apakah pengguna dapat melihat daftar jadwal pasokan di portal Seller.
     */
    public function viewAny(User $user): bool
    {
        return $user->activeRole() === 'SELLER'
            && $user->company !== null
            && $user->company->isVerified();
    }

    /**
     * Menentukan apakah pengguna dapat melihat detail jadwal pasokan tertentu.
     */
    public function view(User $user, SupplySchedule $schedule): bool
    {
        return $user->activeRole() === 'SELLER'
            && $user->id_company !== null
            && (int) $user->id_company === (int) $schedule->listing?->companies_id_company;
    }

    /**
     * Menentukan apakah pengguna dapat membuat jadwal pasokan baru.
     */
    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    /**
     * Menentukan apakah pengguna dapat mengubah jadwal pasokan yang masih aktif.
     */
    public function update(User $user, SupplySchedule $schedule): bool
    {
        return $this->viewAny($user)
            && (int) $user->id_company === (int) $schedule->listing?->companies_id_company
            && $schedule->status === SupplyScheduleStatus::AKTIF;
    }

    /**
     * Menentukan apakah pengguna dapat menghentikan jadwal pasokan yang masih aktif.
     */
    public function stop(User $user, SupplySchedule $schedule): bool
    {
        return $this->update($user, $schedule);
    }
}
