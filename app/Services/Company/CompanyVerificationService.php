<?php

namespace App\Services\Company;

use App\Models\Company;
use App\Models\CompanyDocument;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * PBI-08 (SYM-12): aturan dokumen wajib per tipe mitra dan tinjauan ulang
 * otomatis saat dokumen wajib kedaluwarsa.
 */
class CompanyVerificationService
{
    private const REJECTED_ACTION = 'VERIFIKASI_PERUSAHAAN_DITOLAK';

    public const TIMEZONE = 'Asia/Jakarta';

    /**
     * Label tampilan untuk setiap jenis dokumen perusahaan.
     *
     * @var array<string, string>
     */
    public const DOCUMENT_TYPES = [
        'NIB' => 'NIB / OSS',
        'NPWP' => 'NPWP Perusahaan',
        'AKTA_PENDIRIAN' => 'Akta Pendirian',
        'IZIN_LINGKUNGAN' => 'Izin Lingkungan / UKL-UPL',
        'AMDAL_UKL_UPL' => 'Dokumen AMDAL / UKL-UPL',
        'SURAT_NON_B3' => 'Surat Pernyataan Non-B3',
        'DOKUMEN_PEMANFAATAN' => 'Dokumen Kegiatan Pemanfaatan',
    ];

    public function reject(Company $company, User $actor, string $reason, ?string $ip): void
    {
        DB::transaction(function () use ($company, $actor, $reason, $ip): void {
            $company = Company::query()->lockForUpdate()->findOrFail($company->id_company);
            $previousStatus = $company->status_verifikasi;
            $company->update(['status_verifikasi' => Company::STATUS_REJECTED]);

            DB::table('audit_logs')->insert([
                'waktu' => now(),
                'users_id_user' => $actor->id_user,
                'aksi' => self::REJECTED_ACTION,
                'auditable_type' => 'companies',
                'auditable_id' => $company->id_company,
                'nilai_lama' => json_encode(['status_verifikasi' => $previousStatus]),
                'nilai_baru' => json_encode(['status_verifikasi' => Company::STATUS_REJECTED, 'alasan' => $reason]),
                'ip_address' => $ip,
            ]);
        });
    }

    public function rejectionReason(?Company $company): ?string
    {
        if ($company?->status_verifikasi !== Company::STATUS_REJECTED) {
            return null;
        }

        $snapshot = DB::table('audit_logs')
            ->where('auditable_type', 'companies')
            ->where('auditable_id', $company->id_company)
            ->where('aksi', self::REJECTED_ACTION)
            ->latest('id_audit_log')
            ->value('nilai_baru');

        return is_string($snapshot) ? (json_decode($snapshot, true)['alasan'] ?? null) : null;
    }

    /**
     * Kelompok dokumen wajib sesuai tipe mitra. Setiap kelompok terpenuhi bila
     * salah satu jenis di dalamnya ada dan masih berlaku.
     *
     * @return array<string, list<string>> label kelompok => jenis yang diterima
     */
    public function requiredDocumentGroups(Company $company): array
    {
        $groups = [
            'NIB / OSS' => ['NIB'],
            'Dokumen lingkungan (Izin Lingkungan atau AMDAL/UKL-UPL)' => ['IZIN_LINGKUNGAN', 'AMDAL_UKL_UPL'],
        ];

        if ($company->canActAsSeller()) {
            $groups['Surat Pernyataan Non-B3'] = ['SURAT_NON_B3'];
        }

        if ($company->canActAsBuyer()) {
            $groups['Dokumen Kegiatan Pemanfaatan'] = ['DOKUMEN_PEMANFAATAN'];
        }

        return $groups;
    }

    /**
     * Kelompok dokumen wajib yang belum ada atau sudah kedaluwarsa.
     *
     * @return list<string>
     */
    public function missingRequiredDocuments(Company $company): array
    {
        $today = $this->today();

        $activeTypes = $company->documents()
            ->where('status', '!=', CompanyDocument::STATUS_EXPIRED)
            ->where(function ($q) use ($today) {
                $q->whereNull('berlaku_sampai')->orWhereDate('berlaku_sampai', '>=', $today);
            })
            ->pluck('jenis')
            ->all();

        $missing = [];
        foreach ($this->requiredDocumentGroups($company) as $label => $types) {
            if (array_intersect($types, $activeTypes) === []) {
                $missing[] = $label;
            }
        }

        return $missing;
    }

    /**
     * Tandai dokumen yang masa berlakunya sudah lewat sebagai KEDALUWARSA.
     */
    public function markExpiredDocuments(?Company $company = null): int
    {
        $query = $company ? $company->documents() : CompanyDocument::query();

        return $query
            ->where('status', '!=', CompanyDocument::STATUS_EXPIRED)
            ->whereNotNull('berlaku_sampai')
            ->whereDate('berlaku_sampai', '<', $this->today())
            ->update(['status' => CompanyDocument::STATUS_EXPIRED]);
    }

    /**
     * Kembalikan perusahaan terverifikasi ke antrean tinjauan (PENDING) bila
     * ada dokumen wajibnya yang kedaluwarsa. Mengembalikan jumlah perusahaan.
     */
    public function reviewCompaniesWithExpiredDocuments(): int
    {
        return DB::transaction(function () {
            $this->markExpiredDocuments();

            $count = 0;
            Company::query()
                ->where('status_verifikasi', Company::STATUS_VERIFIED)
                ->whereHas('documents', fn ($q) => $q->where('status', CompanyDocument::STATUS_EXPIRED))
                ->lockForUpdate()
                ->get()
                ->each(function (Company $company) use (&$count) {
                    if ($this->missingRequiredDocuments($company) !== []) {
                        $company->update(['status_verifikasi' => Company::STATUS_PENDING]);
                        $count++;
                    }
                });

            return $count;
        });
    }

    public function needsReReview(Company $company): bool
    {
        return $company->status_verifikasi === Company::STATUS_PENDING
            && $company->documents()->where('status', CompanyDocument::STATUS_EXPIRED)->exists();
    }

    protected function today(): string
    {
        return now(self::TIMEZONE)->toDateString();
    }
}
