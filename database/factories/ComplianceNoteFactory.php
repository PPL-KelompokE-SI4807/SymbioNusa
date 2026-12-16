<?php

namespace Database\Factories;

use App\Enums\ComplianceNoteKind;
use App\Enums\ComplianceNoteStatus;
use App\Models\Company;
use App\Models\ComplianceNote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ComplianceNote>
 */
class ComplianceNoteFactory extends Factory
{
    protected $model = ComplianceNote::class;

    public function definition(): array
    {
        return [
            'jenis' => ComplianceNoteKind::TEMUAN,
            'deskripsi' => fake()->sentence(12),
            'tenggat' => now('Asia/Jakarta')->addDays(14)->toDateString(),
            'status_tindak_lanjut' => ComplianceNoteStatus::TEMUAN,
            'companies_id_company' => Company::factory(),
            'users_id_user' => User::factory()->admin(),
        ];
    }

    public function temuan(): static
    {
        return $this->state(fn (): array => [
            'jenis' => ComplianceNoteKind::TEMUAN,
            'status_tindak_lanjut' => ComplianceNoteStatus::TEMUAN,
        ]);
    }

    public function peringatan(): static
    {
        return $this->state(fn (): array => [
            'jenis' => ComplianceNoteKind::PERINGATAN,
            'status_tindak_lanjut' => ComplianceNoteStatus::PERINGATAN,
        ]);
    }

    public function ditindaklanjuti(): static
    {
        return $this->state(fn (): array => [
            'status_tindak_lanjut' => ComplianceNoteStatus::DITINDAKLANJUTI,
        ]);
    }

    public function selesai(): static
    {
        return $this->state(fn (): array => [
            'status_tindak_lanjut' => ComplianceNoteStatus::SELESAI,
        ]);
    }

    public function forCompany(Company $company): static
    {
        return $this->state(fn (): array => [
            'companies_id_company' => $company->id_company,
        ]);
    }

    public function createdBy(User $user): static
    {
        return $this->state(fn (): array => [
            'users_id_user' => $user->id_user,
        ]);
    }
}
