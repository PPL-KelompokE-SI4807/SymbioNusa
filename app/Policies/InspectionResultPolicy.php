<?php

namespace App\Policies;

use App\Enums\OrderStatus;
use App\Models\Inspection;
use App\Models\InspectionResult;
use App\Models\User;

class InspectionResultPolicy
{
    /**
     * Memeriksa apakah pengguna berhak melihat daftar laporan hasil verifikasi mutu.
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->role, ['INSPECTOR', 'ADMIN'], true);
    }

    /**
     * Memeriksa apakah pengguna berhak melihat laporan hasil verifikasi mutu tertentu.
     */
    public function view(User $user, InspectionResult $result): bool
    {
        $inspection = $result->inspection;

        if ($user->role === 'ADMIN') {
            return true;
        }

        if ($user->role === 'INSPECTOR') {
            return (int) $inspection->users_id_user === (int) $user->id_user;
        }

        if (in_array($user->role, ['SELLER', 'BUYER'], true) && $user->id_company !== null) {
            $po = $inspection->purchaseOrder;

            return $result->isFinal() && in_array((int) $user->id_company, [
                (int) $po->companies_id_seller,
                (int) $po->companies_id_buyer,
            ], true);
        }

        return false;
    }

    /**
     * Memeriksa apakah pengguna berhak membuka halaman laporan mutu untuk penugasan inspeksi tertentu.
     */
    public function viewForInspection(User $user, Inspection $inspection): bool
    {
        if ($user->role === 'ADMIN') {
            return true;
        }

        if ($user->role === 'INSPECTOR') {
            return (int) $inspection->users_id_user === (int) $user->id_user;
        }

        if (in_array($user->role, ['SELLER', 'BUYER'], true) && $user->id_company !== null) {
            $po = $inspection->purchaseOrder;
            $result = $inspection->result;

            return $result !== null
                && $result->isFinal()
                && in_array((int) $user->id_company, [
                    (int) $po->companies_id_seller,
                    (int) $po->companies_id_buyer,
                ], true);
        }

        return false;
    }

    /**
     * Memeriksa apakah Inspector yang ditugaskan berhak menyimpan draf atau memfinalisasi laporan mutu.
     */
    public function save(User $user, Inspection $inspection): bool
    {
        if ($user->role !== 'INSPECTOR' || $user->status !== 'AKTIF') {
            return false;
        }

        if ((int) $inspection->users_id_user !== (int) $user->id_user) {
            return false;
        }

        if ($inspection->status === Inspection::STATUS_DIBATALKAN) {
            return false;
        }

        if (! in_array($inspection->purchaseOrder?->status, [OrderStatus::DIKONFIRMASI, OrderStatus::INSPEKSI], true)) {
            return false;
        }

        return ! ($inspection->result?->isFinal() ?? false);
    }

    /**
     * Memeriksa apakah Inspector berhak memperbarui laporan mutu yang sudah ada.
     */
    public function update(User $user, InspectionResult $result): bool
    {
        return $this->save($user, $result->inspection);
    }

    /**
     * Memeriksa apakah pengguna berhak mengunduh berkas lampiran laporan mutu.
     */
    public function downloadAttachment(User $user, InspectionResult $result): bool
    {
        return $this->view($user, $result) && is_string($result->lampiran_url) && $result->lampiran_url !== '';
    }
}
