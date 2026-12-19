<?php

namespace App\Services\Compliance;

use App\Enums\ComplianceNoteKind;
use App\Enums\ComplianceNoteStatus;
use App\Models\ComplianceNote;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class ComplianceNoteService
{
    /**
     * Bangun query dasar catatan kepatuhan dengan filter pencarian, perusahaan, dan status.
     *
     * @return Builder<ComplianceNote>
     */
    public function filteredQuery(?string $search = null, ?int $companyId = null, ?string $status = null): Builder
    {
        $query = ComplianceNote::query()
            ->with(['company', 'creator'])
            ->orderByDesc('id_compliance_note');

        $trimmedSearch = is_string($search) ? trim($search) : '';
        if ($trimmedSearch !== '') {
            $query->where(function (Builder $sub) use ($trimmedSearch): void {
                $sub->where('deskripsi', 'like', '%'.$trimmedSearch.'%')
                    ->orWhereHas('company', function (Builder $companyQuery) use ($trimmedSearch): void {
                        $companyQuery->where('nama', 'like', '%'.$trimmedSearch.'%')
                            ->orWhere('nib', 'like', '%'.$trimmedSearch.'%');
                    });
            });
        }

        if ($companyId !== null && $companyId > 0) {
            $query->where('companies_id_company', $companyId);
        }

        if ($status !== null && ComplianceNoteStatus::tryFrom($status) !== null) {
            $query->where('status_tindak_lanjut', $status);
        }

        return $query;
    }

    /**
     * Daftar paginasi catatan kepatuhan untuk Admin/DLH.
     *
     * @return LengthAwarePaginator<int, ComplianceNote>
     */
    public function paginateForAdmin(?string $search = null, ?int $companyId = null, ?string $status = null, int $perPage = 10): LengthAwarePaginator
    {
        return $this->filteredQuery($search, $companyId, $status)
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Ambil seluruh catatan kepatuhan sesuai filter aktif tanpa paginasi untuk ekspor laporan.
     *
     * @return Collection<int, ComplianceNote>
     */
    public function getForExport(?string $search = null, ?int $companyId = null, ?string $status = null): Collection
    {
        return $this->filteredQuery($search, $companyId, $status)->get();
    }

    /**
     * Daftar paginasi catatan kepatuhan khusus satu perusahaan (read-only Seller/Buyer).
     *
     * @return LengthAwarePaginator<int, ComplianceNote>
     */
    public function paginateForCompany(int $companyId, ?string $status = null, int $perPage = 10): LengthAwarePaginator
    {
        return $this->filteredQuery(null, $companyId, $status)
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Ringkasan jumlah catatan per status tindak lanjut.
     *
     * @return array{total: int, temuan: int, peringatan: int, ditindaklanjuti: int, selesai: int}
     */
    public function summary(?int $companyId = null): array
    {
        $query = ComplianceNote::query();

        if ($companyId !== null && $companyId > 0) {
            $query->where('companies_id_company', $companyId);
        }

        $counts = $query
            ->select('status_tindak_lanjut', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('status_tindak_lanjut')
            ->pluck('jumlah', 'status_tindak_lanjut');

        $temuan = (int) ($counts[ComplianceNoteStatus::TEMUAN->value] ?? 0);
        $peringatan = (int) ($counts[ComplianceNoteStatus::PERINGATAN->value] ?? 0);
        $ditindaklanjuti = (int) ($counts[ComplianceNoteStatus::DITINDAKLANJUTI->value] ?? 0);
        $selesai = (int) ($counts[ComplianceNoteStatus::SELESAI->value] ?? 0);

        return [
            'total' => $temuan + $peringatan + $ditindaklanjuti + $selesai,
            'temuan' => $temuan,
            'peringatan' => $peringatan,
            'ditindaklanjuti' => $ditindaklanjuti,
            'selesai' => $selesai,
        ];
    }

    /**
     * Catat temuan atau peringatan baru untuk sebuah perusahaan.
     *
     * @param  array{companies_id_company: int|string, jenis: string, deskripsi: string, tenggat: string}  $data
     */
    public function create(array $data, User $actor): ComplianceNote
    {
        $kind = ComplianceNoteKind::from((string) $data['jenis']);
        $initialStatus = $kind === ComplianceNoteKind::PERINGATAN
            ? ComplianceNoteStatus::PERINGATAN
            : ComplianceNoteStatus::TEMUAN;

        return DB::transaction(function () use ($data, $actor, $kind, $initialStatus): ComplianceNote {
            return ComplianceNote::create([
                'companies_id_company' => (int) $data['companies_id_company'],
                'users_id_user' => (int) $actor->id_user,
                'jenis' => $kind,
                'deskripsi' => trim((string) $data['deskripsi']),
                'tenggat' => (string) $data['tenggat'],
                'status_tindak_lanjut' => $initialStatus,
            ]);
        });
    }

    /**
     * Perbarui status tindak lanjut sebuah catatan kepatuhan.
     */
    public function updateStatus(ComplianceNote $note, ComplianceNoteStatus $status): ComplianceNote
    {
        return DB::transaction(function () use ($note, $status): ComplianceNote {
            $note->status_tindak_lanjut = $status;
            $note->save();

            return $note->fresh(['company', 'creator']) ?? $note;
        });
    }

    /**
     * Hapus catatan kepatuhan yang keliru (otorisasi pembuat dicek lewat Policy).
     */
    public function delete(ComplianceNote $note): void
    {
        DB::transaction(function () use ($note): void {
            $note->delete();
        });
    }
}
