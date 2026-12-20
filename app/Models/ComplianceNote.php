<?php

namespace App\Models;

use App\Enums\ComplianceNoteKind;
use App\Enums\ComplianceNoteStatus;
use Database\Factories\ComplianceNoteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Catatan pengawasan dan tindak lanjut DLH (tabel `compliance_notes`, PBI-20 / SYM-24).
 *
 * @property int $id_compliance_note
 * @property ComplianceNoteKind $jenis
 * @property string|null $deskripsi
 * @property Carbon|null $tenggat
 * @property ComplianceNoteStatus $status_tindak_lanjut
 * @property int $companies_id_company
 * @property int $users_id_user
 * @property-read Company $company
 * @property-read User $creator
 */
class ComplianceNote extends Model
{
    /** @use HasFactory<ComplianceNoteFactory> */
    use HasFactory;

    protected $table = 'compliance_notes';

    protected $primaryKey = 'id_compliance_note';

    public $timestamps = false;

    protected $fillable = [
        'jenis',
        'deskripsi',
        'tenggat',
        'status_tindak_lanjut',
        'companies_id_company',
        'users_id_user',
    ];

    protected function casts(): array
    {
        return [
            'jenis' => ComplianceNoteKind::class,
            'tenggat' => 'date',
            'status_tindak_lanjut' => ComplianceNoteStatus::class,
            'companies_id_company' => 'integer',
            'users_id_user' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'companies_id_company', 'id_company');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'users_id_user', 'id_user');
    }
}
